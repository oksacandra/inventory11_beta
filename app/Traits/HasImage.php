<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

trait HasImage
{
    public function uploadImage(Request $request, string $path): ?UploadedFile
    {
        if (!$request->hasFile('image')) {
            return null;
        }

        $image = $request->file('image');
        if (!$image instanceof UploadedFile) {
            throw new RuntimeException('File gambar tidak valid.');
        }

        if ($image->storeAs($path, $image->hashName(), 'public') === false) {
            throw new RuntimeException('Gagal menyimpan gambar.');
        }

        return $image;
    }

    public function updateImage(string $path, Model $model, string $name): Model
    {
        $old = $model->getRawOriginal('image');
        try {
            if (!$model->update(['image' => $name])) {
                throw new RuntimeException('Gagal memperbarui gambar.');
            }
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($path . $name);
            throw $exception;
        }

        if ($old && $old !== $name) {
            Storage::disk('public')->delete($path . basename($old));
        }

        return $model;
    }
}
