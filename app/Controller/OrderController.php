<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\OrderService;
use flight\Engine;
use flight\net\Request;
use flight\Session;

class OrderController
{
    /** @var Engine */
    private $app;

    /** @var OrderService */
    private $orders;

    /** @var Session */
    private $session;

    public function __construct(Engine $app, OrderService $orders, Session $session)
    {
        $this->app = $app;
        $this->orders = $orders;
        $this->session = $session;
    }

    public function employeeIndex(): void
    {
        $this->renderEmployeeList('Commandes', 'orders');
    }

    public function employeeHistory(): void
    {
        $this->renderEmployeeList('Historique personnel', 'history');
    }

    public function managerIndex(): void
    {
        $filter = $this->statusFilter();
        $this->renderPage('gestionaire', 'commandes/list', [
            'orders' => $this->orders->allOrders($filter),
            'statuses' => $this->orders->statuses(),
            'selected_status' => $filter ?? '',
            'csrf_token' => $this->csrfToken(),
            'can_cancel' => true,
            'list_title' => 'Commandes',
        ], 'Commandes', 'orders');
    }

    public function employeeDetail(string $id): void
    {
        $orderId = $this->parseId($id);
        $detail = $orderId === null ? null : $this->orders->detail($orderId, $this->currentUserId());
        if ($detail === null) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }
        $this->renderEmployeeDetail($detail, false);
    }

    public function managerDetail(string $id): void
    {
        $orderId = $this->parseId($id);
        $detail = $orderId === null ? null : $this->orders->detail($orderId);
        if ($detail === null) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }
        $this->renderEmployeeDetail($detail, true);
    }

    public function editOwn(string $id): void
    {
        $orderId = $this->parseId($id);
        $detail = $orderId === null ? null : $this->orders->detail($orderId, $this->currentUserId());
        if ($detail === null) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }
        if (($detail['order']['status'] ?? '') !== 'draft') {
            $this->app->halt(403, 'Seule une commande en brouillon peut être modifiée.');
            return;
        }
        $this->renderEditForm($detail, [], $this->lineQuantities($detail['lines']));
    }

    public function updateOwn(string $id): void
    {
        $orderId = $this->parseId($id);
        if ($orderId === null) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }
        $data = $this->app->request()->data;
        if (!$this->validCsrf((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez la page.');
            return;
        }
        $values = [
            'full_name' => trim((string) ($data->full_name ?? '')),
            'phone' => trim((string) ($data->phone ?? '')),
            'address' => trim((string) ($data->address ?? '')),
        ];
        $quantities = $data->quantities ?? [];
        if ($quantities instanceof \flight\util\Collection) {
            $quantities = $quantities->jsonSerialize();
        }
        if (!is_array($quantities)) {
            $quantities = [];
        }
        $result = $this->orders->updateOwnOrder(
            $orderId,
            $this->currentUserId(),
            $values['full_name'],
            $values['phone'],
            $values['address'],
            $quantities
        );
        if ($result['errors'] !== []) {
            $detail = $this->orders->detail($orderId, $this->currentUserId());
            if ($detail === null) {
                $this->app->halt(404, 'Commande introuvable.');
                return;
            }
            $this->renderEditForm($detail, $result['errors'], $quantities, $values);
            return;
        }
        $this->flash('La commande n°' . $orderId . ' a été mise à jour. Nouveau total : ' . number_format($result['total'], 0, ',', ' ') . ' Ar.');
        $this->app->redirect('/employe/commandes/' . $orderId);
    }

    public function advanceOwn(string $id): void
    {
        $orderId = $this->parseId($id);
        if ($orderId === null) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }
        $data = $this->app->request()->data;
        if (!$this->validCsrf((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez la page.');
            return;
        }
        if (!$this->orders->advanceOwnOrder($orderId, $this->currentUserId())) {
            $this->flash('Cette commande ne peut plus avancer.', 'error');
            $this->app->redirect('/employe/commandes/' . $orderId);
            return;
        }
        $this->flash('Le statut de la commande a été mis à jour.');
        $this->app->redirect('/employe/commandes/' . $orderId);
    }

    public function cancelAsManager(string $id): void
    {
        $orderId = $this->parseId($id);
        if ($orderId === null) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }
        $data = $this->app->request()->data;
        if (!$this->validCsrf((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez la page.');
            return;
        }
        if (!$this->orders->cancelByManager($orderId, $this->currentUserId())) {
            $this->flash('Cette commande ne peut pas être annulée.', 'error');
            $this->app->redirect('/gestionaire/commandes/' . $orderId);
            return;
        }
        $this->flash('La commande n°' . $orderId . ' a été annulée.');
        $this->app->redirect('/gestionaire/commandes/' . $orderId);
    }

    private function renderEmployeeList(string $title, string $activePage): void
    {
        $this->renderPage('employe', 'commandes/list', [
            'orders' => $this->orders->ownOrders($this->currentUserId(), $this->statusFilter()),
            'statuses' => $this->orders->statuses(),
            'selected_status' => $this->statusFilter() ?? '',
            'csrf_token' => $this->csrfToken(),
            'can_cancel' => false,
            'list_title' => $title,
        ], $title, $activePage);
    }

    /** @param array{order: array<string, mixed>, lines: list<array<string, mixed>>, history: list<array<string, mixed>>} $detail */
    private function renderEmployeeDetail(array $detail, bool $manager): void
    {
        $order = $detail['order'];
        $status = (string) ($order['status'] ?? '');
        $this->renderPage($manager ? 'gestionaire' : 'employe', 'commandes/detail', [
            'detail' => $detail,
            'csrf_token' => $this->csrfToken(),
            'can_edit' => !$manager && $status === 'draft',
            'can_advance' => !$manager && in_array($status, ['draft', 'validated'], true),
            'can_cancel' => $manager && in_array($status, ['draft', 'validated'], true),
        ], 'Commande n°' . (int) ($order['id_order'] ?? 0), $manager ? 'orders' : 'orders');
    }

    /**
     * @param array{order: array<string, mixed>, lines: list<array<string, mixed>>, history: list<array<string, mixed>>} $detail
     * @param list<string> $errors
     * @param array<int|string, mixed> $quantities
     * @param array{full_name?: string, phone?: string, address?: string} $values
     */
    private function renderEditForm(array $detail, array $errors, array $quantities, array $values = []): void
    {
        $order = $detail['order'];
        $this->renderPage('employe', 'employe/page/order-form', [
            'products' => $this->orders->availableProducts(),
            'errors' => $errors,
            'values' => array_merge([
                'full_name' => (string) ($order['customer_name'] ?? ''),
                'phone' => (string) ($order['phone'] ?? ''),
                'address' => (string) ($order['delivery_address'] ?? ''),
            ], $values),
            'quantities' => $quantities,
            'csrf_token' => $this->csrfToken(),
            'form_action' => '/employe/commandes/' . (int) $order['id_order'] . '/modifier',
            'submit_label' => 'Enregistrer les modifications',
            'page_heading' => 'Modifier la commande n°' . (int) $order['id_order'],
            'cancel_url' => '/employe/commandes/' . (int) $order['id_order'],
        ], 'Modifier une commande', 'orders');
    }

    /**
     * @param list<array<string, mixed>> $lines
     * @return array<int, int>
     */
    private function lineQuantities(array $lines): array
    {
        $quantities = [];
        foreach ($lines as $line) {
            $quantities[(int) ($line['id_product'] ?? 0)] = (int) ($line['quantity'] ?? 0);
        }
        return $quantities;
    }

    /** @param array<string, mixed> $data */
    private function renderPage(string $section, string $view, array $data, string $title, string $activePage): void
    {
        $baseUrl = (string) ($this->app->get('flight.base_url') ?? '/');
        $userName = $this->session->get('user_name');
        $roleLabel = $section === 'gestionaire' ? 'Gestionnaire' : 'Employé';
        $data['base_url'] = $baseUrl;
        $data['section'] = $section;
        $data['message'] = $this->session->get('order_flash_message');
        $data['message_type'] = $this->session->get('order_flash_type');
        $this->session->set('order_flash_message', null);
        $this->session->set('order_flash_type', null);

        ob_start();
        $this->app->render($view, $data);
        $content = (string) ob_get_clean();
        if (is_string($data['message']) && $data['message'] !== '') {
            $type = $data['message_type'] === 'error' ? 'error' : 'success';
            $content = '<p class="notice notice-' . $type . '" role="status">'
                . htmlspecialchars($data['message'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>' . $content;
        }
        if (Request::getHeader('X-Requested-With') === 'XMLHttpRequest') {
            $this->app->halt(200, $content);
            return;
        }
        $this->app->render($section . '/layout', [
            'base_url' => $baseUrl,
            'section' => $section,
            'role_label' => $roleLabel,
            'user_name' => is_string($userName) && $userName !== '' ? $userName : $roleLabel,
            'csp_nonce' => (string) ($this->app->get('csp_nonce') ?? ''),
            'content' => $content,
            'title' => $title,
            'active_page' => $activePage,
        ]);
    }

    private function currentUserId(): int
    {
        $userId = $this->session->get('user_id');
        return is_numeric($userId) ? (int) $userId : 0;
    }

    private function statusFilter(): ?string
    {
        $status = $this->app->request()->query->status ?? '';
        if (!is_string($status) || !in_array($status, ['draft', 'validated', 'delivered', 'cancelled'], true)) {
            return null;
        }
        return $status;
    }

    private function parseId(string $id): ?int
    {
        return ctype_digit($id) && (int) $id > 0 ? (int) $id : null;
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('order_csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('order_csrf_token', $token);
        }
        return $token;
    }

    private function validCsrf(string $submitted): bool
    {
        $expected = $this->session->get('order_csrf_token');
        return is_string($expected) && $expected !== '' && hash_equals($expected, $submitted);
    }

    private function flash(string $message, string $type = 'success'): void
    {
        $this->session->set('order_flash_message', $message);
        $this->session->set('order_flash_type', $type);
    }
}
