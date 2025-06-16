<?php

namespace App\Services\V1\Utils;

use Exception;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileUploadService
{
    /**
     * @param $file
     * @param $upload_path
     * @param $delete_path
     * @return string|null
     */
    public function uploadFile(object $file, string $upload_path = null, string $delete_path = null): string|null
    {
        try {
            // Upload image
            // Delete old file
            if ($delete_path) {
                $this->delete($delete_path);
            }
            // Upload new file
            return $this->upload($file, $upload_path);
        } catch (Exception $ex) {
            return null;
        }
    }

    /**
     * @param $file
     * @param $upload_path
     * @param $delete_path
     * @param $set_file_name
     * @return string|null
     * @desc Upload file and save file name by given name
     */
    public function uploadFileWithName(object $file, string $upload_path = null, string $delete_path = null, string $set_file_name = ''): string|null
    {
        try {
            // Upload image
            // Delete old file
            if ($delete_path) {
                $this->delete($delete_path);
            }
            // Upload new file
            return $this->uploadWithName($file, $upload_path, $set_file_name);
        } catch (Exception $ex) {
            return null;
        }
    }

    /**
     * @param $file
     * @param $path
     * @return string
     */
    private function upload(object $file, string $path = 'others'): string
    {
        try {
            $name = time() . rand(1111, 9999) . '.' . $file->getClientOriginalExtension();
            // Store image to public disk
//            $uploadedFile = $file->storeAs($path, $name, config('filesystems.default'), 'public');
            $uploadedFile = Storage::disk(config('filesystems.default'))->put($path . '/' . $name, file_get_contents($file), 'public');
            return $name ?? '';
        } catch (\Exception $ex) {
            logger($ex);
            return '';
        }
    }

    /**
     * @param object $file
     * @param string $path
     * @param string $set_file_name
     * @return string
     */
    private function uploadWithName(object $file, string $path = 'others', string $set_file_name = 'test'): string
    {
        try {
            $name = Str::slug($set_file_name) . '-' . time() . rand(1111, 9999) . '.' . $file->getClientOriginalExtension();
            // Store image to public disk
//            $file->storeAs($path, $name, config('filesystems.default'), 'public');
            Storage::disk(config('filesystems.default'))->put($path . '/' . $name, file_get_contents($file), 'public');
            return $name ?? '';
        } catch (\Exception $ex) {
            logger($ex);
            return '';
        }
    }

    /**
     * @param $base64string
     * @param $path
     * @param $disk
     * @param $set_file_name
     * @return string
     */
    public function uploadBase64(string $base64string, string $path = 'others', string $set_file_name = ''): string
    {
        try {
            $extension = explode('/', explode(':', substr($base64string, 0, strpos($base64string, ';')))[1])[1]; // .jpg .png .pdf
            $replace   = substr($base64string, 0, strpos($base64string, ',') + 1);
            $image     = str_replace($replace, '', $base64string);
            $image     = str_replace(' ', '+', $image);
            $imageName = Str::slug($set_file_name) . time() . rand(1111, 9999) . '.' . $extension;

            Storage::disk(config('filesystems.default'))->put($path . '/' . $imageName, base64_decode($image), 'public');

            return $imageName ?? '';
        } catch (\Exception $ex) {
            log_error($ex);
            return '';
        }
    }

    /**
     * @param $path
     * @return void
     */
    public function delete(string $path = ''): void
    {
        try {
            // Delete image form public directory
//            $path = storage_path("app/public/" . $path);
//            if (file_exists($path)) {
//                unlink($path);
//            }
            //check and delete
            if (Storage::disk(config('filesystems.default'))->exists($path)) {
                Storage::disk(config('filesystems.default'))->delete($path);
            }
        } catch (\Exception $ex) {
            logger($ex);
        }
    }
    public function deleteFromURL($url = ''): void
    {
        try {
            //check and delete from s3 url
            if(config('filesystems.default') == 's3') {
                $name = str_replace(config('filesystems.disks.s3.url').'/', '', $url);
                if (Storage::disk(config('filesystems.default'))->exists($name)) {
                    Storage::disk(config('filesystems.default'))->delete($name);
                }
            }else{
                //get file name from url
               //Todo
            }
        } catch (\Exception $ex) {
            logger($ex);
        }
    }
    public function getS3Url($path = '')
    {
        try {
            if (config('filesystems.default') == 's3') {
                return Storage::disk(config('filesystems.default'))->url($path);
            }else{
                //get file name from url
                //Todo
            }
            return '';
        } catch (\Exception $ex) {
            logger($ex);
            return '';
        }
    }

    public function uploadFromURL($file, $path = 'others', $use_original_name = false, $delete_file = null)
    {
        // remove the params from url
        $file = explode('?', $file)[0];
        try {
            if (!$use_original_name) {

                $extension = pathinfo(parse_url($file)['path'], PATHINFO_EXTENSION);
                $ext = 'png';
                if($extension == ''|| $extension == null){
                    //check url is from gavator or not
                    if(strpos($file, 'gravatar') !== false) {
                        $ext = 'png';
                    }else{
//                        return '';
                    }
                }
                $name = time() . '' . rand(1111, 9999) . '.' . $ext;

                // dd($name);
            } else {
                // get the name from url and use it as file name
                $name = basename($file);
                $name = $this->generateSlug($name) . '-' . time() . rand(1111, 9999) . '.' . $file->getClientOriginalExtension();
            }
            // Store image to public disk from url using file_get_contents
            $file_get_contents = file_get_contents($file);

            if ($delete_file) {
                $this->delete($delete_file);
            }

            // now use saveAs to store image to public disk
            $file = Storage::disk(config('filesystems.default'))->put($path . '/' . $name, $file_get_contents, 'public');

            return $name ?? '';
        } catch (\Exception $ex) {
            logger($ex);
            return '';
        }
    }
    function generateSlug($value)
    {
        try {
            return preg_replace('/\s+/u', '-', trim(strtolower($value)));
        } catch (\Exception $e) {
            logger($e);
            return '';
        }
    }
}
