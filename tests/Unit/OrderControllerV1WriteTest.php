<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\api\Reponse;
use App\api\v1\OrderControllerV1;
use App\Models\Order;
use App\Utils\RoleAuthorization;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use PHPUnit\Framework\TestCase;

class OrderControllerV1WriteTest extends TestCase
{
    public function testCreateReturns201AndLocationForAValidOrder(): void
    {
        $order = $this->createMock(Order::class);
        $order->expects(self::once())->method('createOrder')->with(
            2,
            7,
            '2026-12-15 00:00:00',
            [['product_id' => 4, 'quantity' => 3]]
        )->willReturn(['order_id' => 12]);
        $response = $this->createMock(Reponse::class);
        $response->expects(self::once())->method('cree')->with(
            ['id' => 12],
            '/api/v1/commandes/12'
        );

        $controller = $this->controller($order, $response, $this->jsonRequest(
            '{"customer_id":2,"date_commande":"2026-12-15","lines":[{"product_id":4,"quantity":3}]}'
        ));
        $controller->creer();
    }

    public function testCreateRejectsInvalidJsonWith400(): void
    {
        $order = $this->createMock(Order::class);
        $order->expects(self::never())->method('createOrder');
        $response = $this->createMock(Reponse::class);
        $response->expects(self::once())->method('erreur')->with(
            'Corps JSON invalide ou commande mal formée.',
            400
        );

        $controller = $this->controller($order, $response, $this->jsonRequest('{'));
        $controller->creer();
    }

    public function testUpdateReturns200WithUpdatedOrder(): void
    {
        $order = $this->createMock(Order::class);
        $existing = ['id' => 12, 'deleted_at' => null];
        $updated = ['id' => 12, 'deleted_at' => null, 'date_commande' => '2026-12-15 00:00:00'];
        $order->expects(self::exactly(2))->method('findDetail')->with(12)->willReturnOnConsecutiveCalls($existing, $updated);
        $order->expects(self::once())->method('updateOrder')->with(
            12,
            2,
            '2026-12-15 00:00:00'
        )->willReturn(true);
        $response = $this->createMock(Reponse::class);
        $response->expects(self::once())->method('ok')->with($updated);

        $controller = $this->controller($order, $response, $this->jsonRequest(
            '{"customer_id":2,"date_commande":"2026-12-15"}'
        ));
        $controller->modifier(12);
    }

    public function testDeleteSoftDeletesTheOrderAndReturns204(): void
    {
        $order = $this->createMock(Order::class);
        $order->expects(self::once())->method('softDelete')->with(12, 7)->willReturn(true);
        $response = $this->createMock(Reponse::class);
        $response->expects(self::once())->method('sansContenu');

        $controller = $this->controller($order, $response, $this->jsonRequest(''));
        $controller->supprimer(12);
    }

    private function controller(Order $order, Reponse $response, Request $request): OrderControllerV1
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $session = new Session(['start_session' => false, 'test_mode' => true]);
        $session->set('user_id', 7);
        $session->set('role', RoleAuthorization::MANAGER);

        return new OrderControllerV1($app, $order, $response, $session, new RoleAuthorization());
    }

    private function jsonRequest(string $body): Request
    {
        $request = $this->getMockBuilder(Request::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getBody'])
            ->getMock();
        $request->method('getBody')->willReturn($body);
        return $request;
    }
}
