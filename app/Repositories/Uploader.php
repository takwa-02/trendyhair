<?php

namespace App\Repositories;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use Intervention\Image\Facades\Image;

class Uploader
{
    public function storeImageFile($file)
    {
        $filePath = "upload";

        return Storage::disk('public')->put($filePath, $file);
    }

    public function storeImagePublic()
    {
        $filename = time() . '.' . request()->file('thumbnail')->getClientOriginalExtension();

        $file = Image::make(request()->file('thumbnail')->getRealpath());

        $file->orientate();

        $path = base_path('storage/app/public/upload/' . $filename);

        $file->save($path);

        return 'upload/' . $filename;
    }

    public function storeImage($folder, $fileName, $isFile = null)
    {
        if ($isFile) {
            $file = $fileName;
        } else {
            if (!request()->hasFile($fileName)) {
                return null;
            }

            $file = request()->file($fileName);
        }

        $filePath = "$folder";

        return Storage::disk('public')->put($filePath, $file);
    }

    public function storeImageWithCompress($folder, $fileName, $isFile = null, $targetSize = 100)
    {
        if ($isFile) {
            $uploadedFile = $fileName;
        } else {
            if (!request()->hasFile($fileName)) {
                return null;
            }

            $uploadedFile = request()->file($fileName);
        }
        // Get the original file extension
        $originalExtension = $uploadedFile->getClientOriginalExtension();

        $image = Image::make($uploadedFile);

        // Set the initial quality
        $quality = 80; // You can start with a value like 80

        // Target size in bytes (100 KB)
        $targetSizeInBytes = $targetSize * 1024;



        do {
            // Encode the image with the current quality setting
            $encodedImage = $image->encode($originalExtension, $quality);

            // Get the size of the encoded image in bytes
            $imageSizeInBytes = strlen($encodedImage);

            // Debug statements
            info("Quality: $quality");
            info("Image size: $imageSizeInBytes");

            // Decrease the quality if the size is larger than the target size and the quality is within the valid range
            if ($imageSizeInBytes > $targetSizeInBytes && $quality > 0) {
                $quality -= 5; // You can adjust the decrement value as needed
            }
        } while ($imageSizeInBytes > $targetSizeInBytes && $quality > 0);
        // Loop until the image size is less than the target size and the quality is within the valid range


        // Generate a unique file name with the original extension
        $uniqueFileName = uniqid() . '.' . $originalExtension;

        // Save the compressed image to the public storage disk with the unique name
        $filePath = "$folder/$uniqueFileName";
        Storage::disk('public')->put($filePath, $encodedImage);

        return $filePath;
    }

    public function storeVideo($folder, $fileName, $id)
    {
        $md5Name = md5_file(request()->file($fileName)->getRealPath());
        $guessExtension = request()->file($fileName)->guessExtension();

        $filePath = "assets01";
        if (isset($folder) && !empty($folder)) {
            $filePath = "assets01/$folder";
        }
        return request()->file($fileName)->storeAs($filePath, 'meal_' . $id . '_' . $md5Name . '.' . $guessExtension, 's3');
    }

    public function storeVideoAsVideo($folder, $fileName, $id)
    {
        $md5Name = md5_file(request()->file($fileName)->getRealPath());

        $guessExtension = request()->file($fileName)->guessExtension();

        $filePath = "assets01";

        if (isset($folder) && !empty($folder)) {
            $filePath = "assets01/$folder";
        }

        return request()->file($fileName)->storeAs($filePath, 'video_' . $id . '_' . $md5Name . '.' . $guessExtension, 's3');
    }

    public function storeVideoPublic($folder, $fileName, $isFile = null)
    {
        if ($isFile) {
            $file = $fileName;
        } else {
            if (!request()->hasFile($fileName)) {
                return null;
            }

            $file = request()->file($fileName);
        }

        $filePath = "assets01";

        if (isset($folder)) {
            $filePath = "assets01/$folder";
        }

        return Storage::disk('public')->put($filePath, $file);
    }

    public function storeAudioPublic($folder, $fileName, $isFile = null)
    {
        if ($isFile) {
            $file = $fileName;
        } else {
            if (!request()->hasFile($fileName)) return null;

            $file = request()->file($fileName);
        }

        $filePath = "assets01";

        if (isset($folder)) {
            $filePath = "assets01/$folder";
        }

        return Storage::disk('public')->put($filePath, $file);
    }

    public function removeImage($path)
    {
        if (file_exists($path)) {
            unlink($path);
        }
    }

    public function removeFileS3($path)
    {
        Storage::disk()->delete($path);
    }

    public function storeListImage($folder, $fileName)
    {
        return Storage::disk()->put($folder, $fileName);
    }

    public function copyFolder($currentName, $newName)
    {
        $newFolder = base_path('storage/app/' . $newName);

        if (!file_exists($newFolder)) {
            File::copyDirectory(base_path('storage/app/' . $currentName), base_path('storage/app/' . $newName));
        }
    }

    public function uploadImage(array $request, $inputName, $folder)
    {
        $temp = time() . rand(5, 50);
        $ext = $request[$inputName]->getClientOriginalExtension();
        $ext = strtolower($ext);
        $new_file_name = $temp . '.' . $ext;
        $path = "assets/" . $folder;

        if (!File::exists($path)) {
            File::makeDirectory($path, 0777, true, true);
        }

        $upload = $request[$inputName]->move($path, $new_file_name);

        if (isset($upload)) {
            return $new_file_name;
        }

        return null;
    }

    public function storeFile($fileName)
    {
        $file = request()->file($fileName);

        $filePath = "upload";

        return Storage::disk('public')->put($filePath, $file);
    }

    public function storeImageCustom($folder, $fileName, $index = 0, $h = 512, $w = 512, $isSmall = 0)
    {
        if ($index) {
            $file = $fileName;
        } else {
            $file = request()->file($fileName);
        }

        if (!$file) {
            return null;
        }

        $pathCheck = "storage/$folder";
        $fileExtension = $file->getClientOriginalExtension();
        $filename = generateString(10) . "." . $fileExtension;

        if (!file_exists($pathCheck)) {
            File::makeDirectory($pathCheck, 0777, true, true);
        }

        if ($isSmall) {
            Image::make($file->getRealPath())->resize($h, $w)->save($pathCheck . "/" . $filename, 60);
        } else {
            Image::make($file->getRealPath())->resize($h, $w)->save($pathCheck . "/" . $filename);
        }

        return $folder . '/' . $filename;
    }
}
