<?php

declare(strict_types=1);

namespace SamedayCourier\Shipping\Observer\Adminhtml;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Sales\Api\Data\OrderAddressInterface;
use Magento\Sales\Api\OrderAddressRepositoryInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order\Address as OrderAddress;
use Psr\Log\LoggerInterface;
use SamedayCourier\Shipping\Helper\ShippingService;

/**
 * Keep the home-delivery address archive in sync when admin edits the shipping address
 * (mirrors WordPress AdminOrderAddressUpdateAction).
 */
class AdminOrderAddressUpdate implements ObserverInterface
{
    /**
     * @var RequestInterface
     */
    private $request;

    /**
     * @var OrderRepositoryInterface
     */
    private $orderRepository;

    /**
     * @var OrderAddressRepositoryInterface
     */
    private $orderAddressRepository;

    /**
     * @var ShippingService
     */
    private $shippingService;

    /**
     * @var LoggerInterface
     */
    private $logger;

    public function __construct(
        RequestInterface $request,
        OrderRepositoryInterface $orderRepository,
        OrderAddressRepositoryInterface $orderAddressRepository,
        ShippingService $shippingService,
        LoggerInterface $logger
    ) {
        $this->request = $request;
        $this->orderRepository = $orderRepository;
        $this->orderAddressRepository = $orderAddressRepository;
        $this->shippingService = $shippingService;
        $this->logger = $logger;
    }

    public function execute(Observer $observer): void
    {
        $orderId = (int) $observer->getData('order_id');
        if ($orderId <= 0) {
            return;
        }

        $addressId = (int) $this->request->getParam('address_id');
        if ($addressId <= 0) {
            return;
        }

        try {
            /** @var OrderAddressInterface|OrderAddress $address */
            $address = $this->orderAddressRepository->get($addressId);
        } catch (NoSuchEntityException $e) {
            return;
        }

        if ($address->getAddressType() !== OrderAddress::TYPE_SHIPPING) {
            return;
        }

        try {
            $order = $this->orderRepository->get($orderId);
            $this->shippingService->updateHomeDeliverySnapshotFromAddress($order, $address);
        } catch (\Throwable $e) {
            $this->logger->error(
                'Sameday could not archive home-delivery address after admin order address update',
                [
                    'order_id' => $orderId,
                    'exception' => $e->getMessage(),
                ]
            );
        }
    }
}
