<?php

namespace App\Http\Controllers;

use App\Enums\RoleCode;
use App\Models\DesainCustom;
use App\Models\KlaimSupplier;
use App\Models\Pembayaran;
use App\Models\PemeriksaanQc;
use App\Models\PenawaranHarga;
use App\Models\Pengiriman;
use App\Models\PersetujuanPelanggan;
use App\Models\Produk;
use App\Models\RevisiCustom;
use App\Models\RusakPermanen;
use App\Support\PrivateFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BerkasController extends Controller
{
    public function __invoke(Request $request, string $jenis, int $id): StreamedResponse
    {
        $user = $request->user();
        $sales = $user->hasRole(RoleCode::ADMIN_PENJUALAN, RoleCode::ASISTEN_PIMPINAN, RoleCode::PIMPINAN);
        $production = $user->hasRole(RoleCode::KEPALA_PRODUKSI, RoleCode::STAF_QC);
        if ($jenis === 'desain') {
            $design = DesainCustom::findOrFail($id);
            if (! $sales) {
                $revision = $design->revisiCustom;
                $spk = $revision->permintaanProduksi()->whereHas('spkProduksi')->first()?->spkProduksi;
                $assigned = $user->hasRole(RoleCode::OPERATOR_PRODUKSI) && $spk?->ditugaskanKe($user);
                abort_unless(($production || $assigned) && $revision->desainSah($user->hasRole(RoleCode::KEPALA_PRODUKSI))?->is($design), 403);
            }
            $path = $design->file_path;
        } elseif ($jenis === 'perubahan') {
            abort_unless($sales || $user->hasRole(RoleCode::KEPALA_PRODUKSI), 403);
            $path = RevisiCustom::findOrFail($id)->bukti_perubahan_path;
        } elseif ($jenis === 'klaim') {
            abort_unless($user->hasRole(RoleCode::KEPALA_GUDANG, RoleCode::PETUGAS_GUDANG, RoleCode::PIMPINAN), 403);
            $path = KlaimSupplier::findOrFail($id)->bukti_path;
        } elseif ($jenis === 'produk') {
            $path = Produk::findOrFail($id)->foto_path;
        } elseif (in_array($jenis, ['qc', 'rusak'], true)) {
            abort_unless($production || $user->hasRole(RoleCode::PIMPINAN), 403);
            $path = $jenis === 'qc' ? PemeriksaanQc::findOrFail($id)->lampiran_foto_path : RusakPermanen::findOrFail($id)->bukti_foto_path;
        } else {
            abort_unless($sales, 403);
            $path = match ($jenis) {
                'pembayaran' => Pembayaran::findOrFail($id)->bukti_path,
                'persetujuan' => PersetujuanPelanggan::findOrFail($id)->bukti_path,
                'harga' => PenawaranHarga::findOrFail($id)->bukti_harga_path,
                'penerimaan' => Pengiriman::findOrFail($id)->bukti_penerimaan_path,
                default => abort(404),
            };
        }
        $disk = PrivateFile::disk($path);
        abort_unless($disk, 404);
        $storage = Storage::disk($disk);
        $mime = $storage->mimeType($path);

        return $storage->response($path, basename($path), [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }
}
