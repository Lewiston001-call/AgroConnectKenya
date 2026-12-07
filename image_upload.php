
<?php

function uploadImage(array $file, string $type): ?string
{
    $folders = [
        "produce" => "uploads/produce/",
        "profile" => "uploads/profiles/"
    ];

    if (!isset($folders[$type])) {
        throw new RuntimeException("Invalid upload folder.");
    }

    if (!isset($file["error"]) || is_array($file["error"])) {
        throw new RuntimeException("Invalid upload request.");
    }

    if ($file["error"] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file["error"] !== UPLOAD_ERR_OK) {
        $errors = [
            UPLOAD_ERR_INI_SIZE =>
                "The photo exceeds the server upload limit.",
            UPLOAD_ERR_FORM_SIZE =>
                "The photo is too large.",
            UPLOAD_ERR_PARTIAL =>
                "The photo uploaded only partially. Please try again.",
            UPLOAD_ERR_NO_TMP_DIR =>
                "The server temporary upload folder is missing.",
            UPLOAD_ERR_CANT_WRITE =>
                "The server could not write the uploaded photo.",
            UPLOAD_ERR_EXTENSION =>
                "A PHP extension stopped the upload."
        ];

        throw new RuntimeException(
            $errors[$file["error"]] ?? "Photo upload failed."
        );
    }

    if (($file["size"] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException(
            "The photo must not exceed 5 MB."
        );
    }

    if (
        empty($file["tmp_name"]) ||
        !is_uploaded_file($file["tmp_name"])
    ) {
        throw new RuntimeException(
            "The uploaded file is invalid."
        );
    }

    $imageInfo = @getimagesize($file["tmp_name"]);

    if ($imageInfo === false) {
        throw new RuntimeException(
            "The selected file is not a valid image."
        );
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file["tmp_name"]);

    $extensions = [
        "image/jpeg" => "jpg",
        "image/png"  => "png",
        "image/webp" => "webp"
    ];

    if (!isset($extensions[$mime])) {
        throw new RuntimeException(
            "Please upload a JPG, PNG or WEBP image."
        );
    }

    $folder = __DIR__ . DIRECTORY_SEPARATOR .
        str_replace("/", DIRECTORY_SEPARATOR, $folders[$type]);

    if (!is_dir($folder)) {
        throw new RuntimeException(
            "Upload folder is missing: uploads/" . $type
        );
    }

    if (!is_writable($folder)) {
        throw new RuntimeException(
            "The uploads/" . $type .
            " folder is not writable. Check its Windows folder permissions."
        );
    }

    $filename = bin2hex(random_bytes(16)) .
        "." . $extensions[$mime];

    $destination = $folder . $filename;

    if (!move_uploaded_file($file["tmp_name"], $destination)) {
        throw new RuntimeException(
            "Could not save the photo. Check the upload folder and PHP settings."
        );
    }

    return $folders[$type] . $filename;
}
