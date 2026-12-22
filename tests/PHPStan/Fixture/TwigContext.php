<?php

declare(strict_types=1);

namespace App\Order\Infrastructure\Http\Controller;

use App\Order\Domain\Dto\OrderDto;
use App\Order\Infrastructure\Orm\Entity\Order;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Twig\Environment;

final class OrderController
{
    public function show(Environment $twig, Order $order, OrderDto $dto, \DateTimeImmutable $date): void
    {
        $twig->render('order.html.twig', ['order' => $order]); // error
        $twig->render('order.html.twig', ['rows' => [['order' => $order]]]); // error
        $twig->render('order.html.twig', ['order' => $dto, 'date' => $date, 'total' => 1]);
        (new TemplatedEmail())->context(['order' => $order]); // error
    }
}
