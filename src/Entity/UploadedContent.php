<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

class UploadedContent
{
    private UploadedContentRange $uploadedContentRange;

    /**
     * @param UploadedContentRange|string $uploadedContentRange
     * @param resource|string $content
     */
    public function __construct(UploadedContentRange|string $uploadedContentRange, private $content)
    {
        if ($uploadedContentRange instanceof UploadedContentRange) {
            $this->uploadedContentRange = $uploadedContentRange;
        } else {
            $this->uploadedContentRange = new UploadedContentRange($uploadedContentRange);
        }
    }

    public function getUploadedContentRange(): UploadedContentRange
    {
        return $this->uploadedContentRange;
    }

    /**
     *
     * @return string|resource
     */
    public function getContent()
    {
        return $this->content;
    }
}
