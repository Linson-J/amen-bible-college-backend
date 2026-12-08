<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\PaymentProof;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;

class ProofStorageService
{
    public function disk(): string
    {
        return config('filesystems.private_disk', 'local');
    }

    /** Re-encode images (strips EXIF/GPS), store PDFs as-is, always under a random name on the private disk. */
    public function store(Payment $payment, UploadedFile $file): PaymentProof
    {
        $mime = $file->getMimeType(); // real MIME via finfo
        $width = $height = null;

        if ($mime === 'application/pdf') {
            $bytes = file_get_contents($file->getRealPath());
            $ext = 'pdf';
        } else {
            $image = ImageManager::usingDriver(Driver::class)->decodePath($file->getRealPath());
            $image->orient(); // apply EXIF rotation before the metadata is dropped on re-encode
            $width = $image->width();
            $height = $image->height();
            $bytes = (string) $image->encodeUsingFormat(Format::JPEG, quality: 85);
            $mime = 'image/jpeg';
            $ext = 'jpg';
        }

        $path = 'payment-proofs/'.now()->format('Y/m').'/'.Str::uuid().'.'.$ext;
        Storage::disk($this->disk())->put($path, $bytes);

        return $payment->proofs()->create([
            'disk' => $this->disk(),
            'path' => $path,
            'original_name' => Str::limit(basename((string) $file->getClientOriginalName()), 150, ''),
            'mime' => $mime,
            'size_bytes' => strlen($bytes),
            'sha256' => hash('sha256', $bytes),
            'width' => $width,
            'height' => $height,
        ]);
    }
}
