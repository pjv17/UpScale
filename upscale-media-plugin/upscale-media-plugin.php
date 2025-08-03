<?php
/*
Plugin Name: UpScale Cloudinary
Description: Upload and upscale images using Cloudinary
Version: 1.0
Author: PJ
*/

require_once __DIR__ . '/vendor/autoload.php';

use Cloudinary\Configuration\Configuration;
use Cloudinary\Api\Upload\UploadApi;
use Cloudinary\Api\Admin\AdminApi;
use Cloudinary\Transformation\Resize;
use Cloudinary\Transformation\Background;
use Cloudinary\Tag\ImageTag;

add_shortcode('upscale_media', 'pj_upscale_shortcode');

function pj_upscale_shortcode()
{
    $output = "";

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $file_tmp = $_FILES['image']['tmp_name'];
        $file_name = basename($_FILES['image']['name']);

        Configuration::instance("cloudinary://875358231295465:xAxAiGUGUhBVidUwbgpZJZnA8fc@dloc2rpc0?secure=true");

        try {
            $upload = new UploadApi();
            $uploadResult = $upload->upload($file_tmp, [
                'public_id' => pathinfo($file_name, PATHINFO_FILENAME),
                'use_filename' => true,
                'overwrite' => true,
            ]);

            $public_id = $uploadResult['public_id'];

            $admin = new AdminApi();
            $assetDetails = $admin->asset($public_id, ['colors' => true]);

            $imgtag = (new ImageTag($public_id))
                ->resize(Resize::pad()->width(600)->height(600)->background(Background::predominant()));

            $output .= "<p><strong>Uploaded:</strong> {$file_name}</p>";
            $output .= "<p><strong>Colors:</strong> " . json_encode($assetDetails['colors']) . "</p>";
            $output .= "<p><strong>Transformed Image:</strong><br>{$imgtag}</p>";

        } catch (Exception $e) {
            $output .= "<p style='color:red;'>Error: " . $e->getMessage() . "</p>";
        }
    }

    ob_start();
    ?>
    <form method="post" enctype="multipart/form-data">
        <label><strong>Select image to upscale:</strong></label><br>
        <input type="file" name="image" required><br><br>
        <button type="submit">Upscale Now</button>
    </form>
    <div><?= $output ?></div>
    <?php
    return ob_get_clean();
}
