<?php

namespace App\Http\Controllers;

use App\Models\DeliveryReceipt;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReceiptPhotoController extends Controller
{
    /**
     * Sajikan foto struk dari penyimpanan privat. Tidak ada URL publik terbuka.
     */
    public function __invoke(DeliveryReceipt $receipt): StreamedResponse
    {
        abort_if(blank($receipt->photo_path), 404, 'Foto struk belum diunggah.');

        $disk = Storage::disk('local');

        abort_unless($disk->exists($receipt->photo_path), 404, 'Berkas foto tidak ditemukan.');

        return $disk->response($receipt->photo_path);
    }
}
