<?php

declare(strict_types=1);

namespace App\Order\Infrastructure\Http\Controller;

use App\Order\Domain\Dto\OrderDto;
use App\Order\Infrastructure\Http\View\OrderPage;
use App\Order\Infrastructure\Orm\Entity\Order;
use App\Order\Infrastructure\View\OrderRenderer;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;
use Vendor\Http\View\VendorPage;

final class OrderController
{
    public function show(Environment $twig, Order $order, OrderDto $dto, \DateTimeImmutable $date): void
    {
        $twig->render('order.html.twig', ['order' => $order]); // error
        $twig->render('order.html.twig', ['rows' => [['order' => $order]]]); // error
        $twig->render(context: ['order' => $order], name: 'order.html.twig'); // error
        $twig->render('order.html.twig', ['order' => $dto, 'date' => $date, 'total' => 1]);
        (new TemplatedEmail())->context(['order' => $order]); // error
    }
}

final class OrderPageController extends AbstractController
{
    public function forbidden(Order $order, OrderRenderer $renderer, VendorPage $vendorPage, Response $response): void
    {
        $this->render('order.html.twig', ['order' => $order]); // error
        $this->render('order.html.twig', ['rows' => [['order' => $order]]]); // error
        $this->render('order.html.twig', ['renderer' => $renderer]); // error
        $this->render('order.html.twig', ['page' => $vendorPage]); // error
        $this->render('order.html.twig', response: $response, parameters: ['order' => $order]); // error
        $this->render(parameters: ['order' => $order], view: 'order.html.twig'); // error
        $this->renderView('order.html.twig', ['order' => $order]); // error
        $this->renderBlock('order.html.twig', 'detail', ['order' => $order]); // error
        $this->renderBlockView('order.html.twig', 'detail', ['order' => $order]); // error
    }

    /**
     * @param FormInterface<Order> $form
     */
    public function allowed(OrderDto $dto, OrderPage $page, FormInterface $form, FormView $formView, Response $response): void
    {
        $this->render('order.html.twig');
        $this->render('order.html.twig', response: $response);
        $this->render('order.html.twig', ['order' => $dto, 'page' => $page, 'pages' => [$page]], $response);
        $this->render('order.html.twig', ['form' => $form, 'view' => $formView, 'created' => $form->createView()]);
        $this->renderView('order.html.twig', ['total' => 1, 'title' => 'Order', 'paid' => true, 'note' => null]);
        $this->renderBlock('order.html.twig', 'detail', ['order' => $dto], $response);
        $this->renderBlockView('order.html.twig', 'detail', ['page' => $page]);
    }
}

final class OrderExport
{
    public function export(OrderRenderer $renderer, Order $order): void
    {
        $renderer->render('order.csv', ['order' => $order]);
        $this->render('order.csv', ['order' => $order]);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function render(string $file, array $data): void
    {
    }
}

namespace App\Order\Infrastructure\View;

final class OrderRenderer
{
    /**
     * @param array<string, mixed> $data
     */
    public function render(string $file, array $data): void
    {
    }
}

namespace Vendor\Http\View;

final class VendorPage
{
}
