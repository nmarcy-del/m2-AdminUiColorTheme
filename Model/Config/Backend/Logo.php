<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Model\Config\Backend;

use Del001\AdminUiColorSwap\Model\Logo as LogoFile;
use Magento\Config\Model\Config\Backend\Image;
use Magento\Framework\Exception\LocalizedException;

class Logo extends Image
{
    protected $_maxFileSize = LogoFile::MAX_SIZE;

    public function beforeSave()
    {
        $value = $this->getValue();
        if (is_array($value) && empty($value['delete'])) {
            $filename = $value['value'] ?? '';
            if ($filename !== '' && !LogoFile::isFilename($filename)) {
                throw new LocalizedException(__('Invalid logo filename.'));
            }
        }

        return parent::beforeSave();
    }

    protected function getFileData()
    {
        $filePath = $this->_requestData->getTmpName($this->getPath());
        if (!$filePath) {
            return [];
        }

        if (!is_string($filePath) || !is_uploaded_file($filePath)) {
            throw new LocalizedException(__('Invalid logo upload.'));
        }

        $this->validateMaxSize($filePath);
        $image = LogoFile::sanitizeUpload($filePath);

        if ($image === null) {
            throw new LocalizedException(__(
                'Upload a valid PNG or JPEG logo up to %1 × %1 pixels and %2 MiB before and after image processing.',
                LogoFile::MAX_DIMENSION,
                LogoFile::MAX_SIZE / 1024
            ));
        }

        // Preserve PHP's authenticated upload path for Magento's native uploader.
        // Never publish the original untrusted bytes.
        if (@file_put_contents($filePath, $image['bytes'], LOCK_EX) !== strlen($image['bytes'])) {
            throw new LocalizedException(__('Could not process the logo upload.'));
        }

        return [
            'tmp_name' => $filePath,
            'name' => 'logo-' . bin2hex(random_bytes(16)) . '.' . $image['extension'],
        ];
    }

    protected function _getAllowedExtensions()
    {
        return ['png', 'jpg'];
    }
}
