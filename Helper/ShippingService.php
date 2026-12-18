<?php

namespace SamedayCourier\Shipping\Helper;

use Magento\Framework\App\ObjectManager;
use Magento\Directory\Model\Region;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Api\Data\OrderAddressInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderAddressRepositoryInterface;

class ShippingService
{
    public const SHIPPING_METHOD_PREFIX = 'Sameday Courier';

    public const SHIPPING_METHOD_CODE = 'samedaycourier';

    /**
     * @var OrderRepositoryInterface $orderRepository
     */
    private $orderRepository;

    /**
     * @var OrderAddressRepositoryInterface $orderAddressRepository
     */
    private $orderAddressRepository;

    /**
     * @var SerializerInterface
     */
    private $serializer;

    public function __construct(
        OrderRepositoryInterface $orderRepository,
        OrderAddressRepositoryInterface $orderAddressRepository,
        SerializerInterface $serializer
    )
    {
        $this->orderRepository = $orderRepository;
        $this->orderAddressRepository = $orderAddressRepository;
        $this->serializer = $serializer;
    }

    public function updateShippingAddress(
        OrderAddressInterface $shippingAddress,
        string $city,
        string $county,
        string $street
    ): void
    {
        $shippingAddress->setCity($city);
        $shippingAddress->setRegion($county);
        $shippingAddress->setStreet($street);

        $objectManager = ObjectManager::getInstance();

        /** @var Region $region */
        $region = $objectManager->create(Region::class);
        $regionId = $region->loadByName(
                $county,
                $shippingAddress->getCountryId()
            )->getId()
        ;

        $shippingAddress->setRegionId($regionId);

        $this->orderAddressRepository->save($shippingAddress);
    }

    /**
     * Build the home-delivery destination snapshot (same shape as checkout archive).
     *
     * @param OrderAddressInterface $shippingAddress
     * @return array
     */
    public function buildHomeDeliverySnapshot(OrderAddressInterface $shippingAddress): array
    {
        return [
            'city' => $shippingAddress->getCity(),
            'street' => $shippingAddress->getStreet(),
            'region' => $shippingAddress->getRegion(),
        ];
    }

    /**
     * Assign HD snapshot on the order model (persisted by a later order save).
     *
     * @param OrderInterface $order
     * @param OrderAddressInterface $shippingAddress
     * @return void
     */
    public function assignHomeDeliverySnapshot(
        OrderInterface $order,
        OrderAddressInterface $shippingAddress
    ): void {
        $order->setData(
            'samedaycourier_destination_address_hd',
            $this->serializer->serialize($this->buildHomeDeliverySnapshot($shippingAddress))
        );
    }

    /**
     * Refresh and persist the HD archive from the current Magento shipping address
     * (WordPress: updateHomeDeliverySnapshotFromOrder on admin address save).
     *
     * @param OrderInterface $order
     * @param OrderAddressInterface $shippingAddress
     * @return void
     */
    public function updateHomeDeliverySnapshotFromAddress(
        OrderInterface $order,
        OrderAddressInterface $shippingAddress
    ): void {
        $this->assignHomeDeliverySnapshot($order, $shippingAddress);
        $this->orderRepository->save($order);
    }

    /**
     * Re-apply archived HD destination when generating a home-delivery AWB
     * (WordPress: activateHomeDelivery / AWB recipient from HD snapshot).
     *
     * @param OrderAddressInterface $shippingAddress
     * @param bool $isLockerService
     * @param array|null $hdAddress
     * @return bool
     */
    public function restoreHomeDeliveryAddressForAwb(
        OrderAddressInterface $shippingAddress,
        bool $isLockerService,
        ?array $hdAddress
    ): bool {
        if ($isLockerService || empty($hdAddress)) {
            return false;
        }

        $street = $hdAddress['street'] ?? '';
        $this->updateShippingAddress(
            $shippingAddress,
            (string) ($hdAddress['city'] ?? ''),
            (string) ($hdAddress['region'] ?? ''),
            is_array($street) ? implode(' ', $street) : (string) $street
        );

        return true;
    }

    public function updateShippingMethod(
        OrderInterface $order,
        string $shippingMethodDescription
    ): void
    {
        $order->setShippingDescription(
            sprintf(
                '%s - %s',
                self::SHIPPING_METHOD_PREFIX,
                $shippingMethodDescription
            )
        );

        $this->orderRepository->save($order);
    }
}
