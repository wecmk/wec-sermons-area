<?php

namespace App\Controller;

use App\Entity\UploadedContent;
use App\Services\Filesystem\FilesystemService;
use Psr\Log\LoggerInterface;
use Ramsey\Uuid\Exception\InvalidUuidStringException;
use Ramsey\Uuid\Uuid;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileNotFoundException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route(path: '/api', name: 'api_')]
class ApiFilesResumableRestController extends AbstractController
{
    #[Route(path: '/attachment_metadatas/{id}/binary', name: 'attachment_binary_put', methods: ['PUT'])]
    public function resumableUploadContinue(
        Request $request,
        LoggerInterface $logger,
        FilesystemService $filesystemService,
        string $id
    ): Response {
        try {
            $uuid = Uuid::fromString($id);
        } catch (InvalidUuidStringException) {
            throw $this->createNotFoundException('Invalid attachment UUID.');
        }

        $contentRange = $request->headers->get('Content-Range');
        if ($contentRange === null || $contentRange === '') {
            return new Response('Missing Content-Range header.', Response::HTTP_BAD_REQUEST);
        }

        $uploadedContent = new UploadedContent(
            $contentRange,
            $request->getContent()
        );

        try {
            $pointer = $filesystemService->appendContentToFile($uuid, $uploadedContent);
            $fileMetadata = $filesystemService->getFileMetadata($uuid);
        } catch (FileNotFoundException) {
            throw $this->createNotFoundException('Attachment metadata not found.');
        }

        if ($pointer === (int) $fileMetadata->getContentLength()) {
            $hashIsValid = $filesystemService->hashIsValid($uuid);
            $logger->info('Is Hash Valid: ' . ($hashIsValid ? 'true' : 'false'));
            if ($hashIsValid) {
                $attachmentMetadata = $filesystemService->completeAndValidateUpload($uuid);
                $body = [
                    'id' => $attachmentMetadata->getId(),
                    'uuid' => $attachmentMetadata->getUuid(),
                    'mimeType' => $attachmentMetadata->getMimeType(),
                    'contentLength' => $attachmentMetadata->getContentLength(),
                    'complete' => $attachmentMetadata->getComplete(),
                    'hash' => $attachmentMetadata->getHash(),
                ];

                return $this->json($body, Response::HTTP_CREATED);
            }

            $response = new Response();
            $response->setStatusCode(Response::HTTP_BAD_REQUEST, 'Hash does not match. Retry upload');

            return $response;
        }

        $response = new Response();
        $response->setStatusCode(Response::HTTP_PERMANENTLY_REDIRECT, 'Resume Incomplete');
        $response->headers->set('Content-Range', '0-' . ($pointer - 1));

        return $response;
    }
}
