<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Model\ResourceModel;

use Hryvinskyi\CustomerSignInSms\Model\PhoneStoreInterface;
use Magento\Framework\App\ResourceConnection;

/**
 * Keeps each number in a row keyed by its factor; a foreign key deletes the row with the factor
 */
class PhoneStore implements PhoneStoreInterface
{
    public const TABLE = 'hryvinskyi_customer_sign_in_sms';

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * @inheritDoc
     */
    public function save(int $factorId, string $e164): void
    {
        $this->resource->getConnection()->insertOnDuplicate(
            $this->table(),
            ['factor_id' => $factorId, 'phone' => $e164],
            ['phone']
        );
    }

    /**
     * @inheritDoc
     */
    public function find(int $factorId): ?string
    {
        $connection = $this->resource->getConnection();
        // The connection answers false, not a string, when there is no row
        $phone = (string)$connection->fetchOne(
            $connection->select()->from($this->table(), ['phone'])->where('factor_id = ?', $factorId)
        );

        return $phone === '' ? null : $phone;
    }

    /**
     * The table's name, with the installation's table prefix
     *
     * @return string
     */
    private function table(): string
    {
        return $this->resource->getTableName(self::TABLE);
    }
}
