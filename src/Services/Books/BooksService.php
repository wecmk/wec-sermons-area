<?php

namespace App\Services\Books;

use App\Entity\BibleBooks;
use App\Repository\BibleBooksRepository;

class BooksService
{
    public function __construct(private readonly BibleBooksRepository $bibleBooksRepository)
    {
    }

    /**
     * @return list<string>
     */
    public function asBibleNameArray(): array
    {
        return array_map(fn (BibleBooks $object): string => (string) $object->getBook(), $this->bibleBooksRepository->findBy([], ['sort' => 'ASC']));
    }
}
