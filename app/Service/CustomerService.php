<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Customer;
use App\Model\CustomerOrder;
use App\Model\OrderStatus;
use flight\database\SimplePdo;

class CustomerService
{
    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /** @return Customer[] */
    public function all(): array
    {
        $records = (new Customer($this->db))->orderByColumn('full_name')->findAll();
        $customers = [];
        foreach ($records as $record) {
            if ($record instanceof Customer) {
                $customers[] = $record;
            }
        }
        return $customers;
    }

    public function find(int $id): ?Customer
    {
        $customer = (new Customer($this->db))->find($id);
        return $customer instanceof Customer && $customer->isHydrated() ? $customer : null;
    }

    public function findByIdentity(string $fullName, string $phone): ?Customer
    {
        $normalizedName = $this->normalizeName($fullName);
        $normalizedPhone = $this->normalizePhone($phone);
        foreach ($this->all() as $customer) {
            if (
                $this->normalizeName((string) $customer->full_name) === $normalizedName
                && $this->normalizePhone((string) ($customer->phone ?? '')) === $normalizedPhone
            ) {
                return $customer;
            }
        }
        return null;
    }

    public function identityExists(string $fullName, string $phone, ?int $exceptId = null): bool
    {
        $normalizedName = $this->normalizeName($fullName);
        $normalizedPhone = $this->normalizePhone($phone);
        foreach ($this->all() as $customer) {
            if ($exceptId !== null && (int) $customer->id_customer === $exceptId) {
                continue;
            }
            if (
                $this->normalizeName((string) $customer->full_name) === $normalizedName
                && $this->normalizePhone((string) ($customer->phone ?? '')) === $normalizedPhone
            ) {
                return true;
            }
        }
        return false;
    }

    private function normalizeName(string $fullName): string
    {
        if (class_exists('Normalizer')) {
            $normalized = \Normalizer::normalize(trim($fullName), \Normalizer::FORM_D);
            if (is_string($normalized)) {
                $fullName = $normalized;
            }
        }

        $withoutCombiningMarks = preg_replace('/\p{M}+/u', '', $fullName);
        if (is_string($withoutCombiningMarks)) {
            $fullName = $withoutCombiningMarks;
        }

        $withoutAccents = strtr($fullName, [
            'À' => 'A', 'Á' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'Å' => 'A', 'Æ' => 'AE',
            'Ç' => 'C', 'È' => 'E', 'É' => 'E', 'Ê' => 'E', 'Ë' => 'E', 'Ì' => 'I', 'Í' => 'I',
            'Î' => 'I', 'Ï' => 'I', 'Ñ' => 'N', 'Ò' => 'O', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O',
            'Ö' => 'O', 'Ù' => 'U', 'Ú' => 'U', 'Û' => 'U', 'Ü' => 'U', 'Ý' => 'Y', 'Ÿ' => 'Y',
            'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'æ' => 'ae',
            'ç' => 'c', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ì' => 'i', 'í' => 'i',
            'î' => 'i', 'ï' => 'i', 'ñ' => 'n', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o',
            'ö' => 'o', 'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ý' => 'y', 'ÿ' => 'y',
            'Œ' => 'OE', 'œ' => 'oe', 'ß' => 'ss',
        ]);

        $lowercase = function_exists('mb_strtolower')
            ? mb_strtolower($withoutAccents, 'UTF-8')
            : strtolower($withoutAccents);
        $withoutSpaces = preg_replace('/[\s\p{Z}]+/u', '', $lowercase);
        if (is_string($withoutSpaces)) {
            return $withoutSpaces;
        }
        $fallback = preg_replace('/\s+/', '', $lowercase);
        return is_string($fallback) ? $fallback : $lowercase;
    }

    private function normalizePhone(string $phone): string
    {
        return (string) preg_replace('/\D+/', '', $phone);
    }

    /** @return CustomerOrder[] */
    public function ordersFor(int $customerId): array
    {
        $records = (new CustomerOrder($this->db))
            ->eq('id_customer', $customerId)
            ->orderByColumn('ordered_at', 'DESC')
            ->findAll();
        $orders = [];
        foreach ($records as $record) {
            if ($record instanceof CustomerOrder) {
                $orders[] = $record;
            }
        }
        return $orders;
    }

    /** @return array<int, string> */
    public function orderStatusLabels(): array
    {
        $labels = [];
        foreach ((new OrderStatus($this->db))->orderByColumn('sort_order')->findAll() as $status) {
            if ($status instanceof OrderStatus) {
                $labels[(int) $status->id_status] = (string) $status->label;
            }
        }
        return $labels;
    }

    public function create(string $fullName, string $phone, string $address): Customer
    {
        $customer = new Customer($this->db);
        $customer->copyFrom([
            'full_name' => $fullName,
            'phone' => $phone,
            'address' => $address,
        ]);
        $customer->insert();
        return $customer;
    }

    public function update(int $id, string $fullName, string $phone, string $address): ?Customer
    {
        $customer = $this->find($id);
        if ($customer === null) {
            return null;
        }

        $customer->copyFrom([
            'full_name' => $fullName,
            'phone' => $phone,
            'address' => $address,
        ]);
        $customer->update();
        return $customer;
    }

    public function delete(int $id): bool
    {
        $customer = $this->find($id);
        return $customer !== null && $customer->delete();
    }
}
