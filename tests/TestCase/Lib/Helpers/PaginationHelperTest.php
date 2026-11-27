<?php

declare(strict_types = 1);

namespace RestApi\Test\TestCase\Lib\Helpers;

use Cake\Http\Exception\BadRequestException;
use Cake\Http\ServerRequest;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use RestApi\Controller\Traits\RestApiPaginationTrait;
use RestApi\Lib\Helpers\PaginationHelper;

class PaginationHelperTest extends TestCase
{
    private function helperWithQuery(array $query): PaginationHelper
    {
        return new PaginationHelper(new ServerRequest(['query' => $query]));
    }

    public function testGetPageAndLimit_withoutParams_returnsDefaults()
    {
        $helper = $this->helperWithQuery([]);

        $this->assertSame([1, 10, 25], [$helper->getPage(), $helper->getLimit(), $helper->getLimit(25)]);
    }

    public function testGetPageAndLimit_withValidParams_returnsThemAsInt()
    {
        $helper = $this->helperWithQuery(['page' => '3', 'limit' => '50']);

        $this->assertSame([3, 50], [$helper->getPage(), $helper->getLimit()]);
    }

    public static function invalidValues(): array
    {
        return [
            'zero' => ['0'],
            'negative' => ['-1'],
            'text' => ['asdf'],
            'number followed by text' => ['5abc'],
            'decimal' => ['1.5'],
            'empty' => [''],
            'array' => [['1']],
            'beyond integer range' => ['99999999999999999999'],
        ];
    }

    #[DataProvider('invalidValues')]
    public function testGetPage_withInvalidValue_throwsBadRequest($value)
    {
        $helper = $this->helperWithQuery(['page' => $value]);

        $this->expectException(BadRequestException::class);
        $this->expectExceptionMessage('Query parameter page must be a positive integer');
        $helper->getPage();
    }

    #[DataProvider('invalidValues')]
    public function testGetLimit_withInvalidValue_throwsBadRequest($value)
    {
        $helper = $this->helperWithQuery(['limit' => $value]);

        $this->expectException(BadRequestException::class);
        $this->expectExceptionMessage('Query parameter limit must be a positive integer');
        $helper->getLimit();
    }

    public function testCalculateOffset_whenOffsetOverflowsInteger_throwsBadRequest()
    {
        $this->expectException(BadRequestException::class);
        $this->expectExceptionMessage('Page ' . PHP_INT_MAX . ' is too high');
        PaginationHelper::calculateOffset(PHP_INT_MAX, 10);
    }

    public function testPaginationTrait_withInvalidLimit_throwsBadRequest()
    {
        $controller = new class (new ServerRequest(['query' => ['limit' => '0']])) {
            use RestApiPaginationTrait;

            public function __construct(public ServerRequest $request)
            {
            }

            public function limit(): int
            {
                return $this->getLimit();
            }
        };

        $this->expectException(BadRequestException::class);
        $this->expectExceptionMessage('Query parameter limit must be a positive integer');
        $controller->limit();
    }

    public function testPaginationTrait_withoutLimit_usesConfiguredDefault()
    {
        $controller = new class (new ServerRequest()) {
            use RestApiPaginationTrait;

            public function __construct(public ServerRequest $request)
            {
                $this->setDefaultLimit(30);
            }

            public function pageAndLimit(): array
            {
                return [$this->getPage(), $this->getLimit()];
            }
        };

        $this->assertSame([1, 30], $controller->pageAndLimit());
    }
}
