<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AccountAccess implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = model(UserModel::class)->signedInUser();
        if ($user === null) {
            session()->remove('user_id');

            if ($request->is('get')) {
                // Build from the matched app path and configured origin, without a submitted return URL.
                $uri = $request->getUri();
                $path = $uri->getRoutePath();
                $query = $uri->getQuery();
                if (preg_match('#\A[a-z0-9_-]+(?:/[a-z0-9_-]+)*/?\z#i', $path)) {
                    session()->set('login_destination', site_url($path) . ($query === '' ? '' : '?' . $query));
                }
            }

            return redirect()->to(site_url('masuk'));
        }

        $allowed = match ($arguments[0] ?? '') {
            '' => true,
            'admin' => $user['role'] === 'ADMIN',
            'seller' => $this->ownsShop($user['id']),
            'shop' => $this->ownsShop($user['id'], service('router')->params()[0] ?? ''),
            default => false,
        };

        if (! $allowed) {
            return service('response')->noCache()->setStatusCode(403)->setBody(view('account/area', [
                'title' => 'Akses ditolak',
                'message' => 'Akun Anda tidak memiliki akses ke halaman ini.',
            ]));
        }

        return null;
    }

    private function ownsShop(string|int $userId, ?string $shopId = null): bool
    {
        $shops = db_connect()->table('shops')->select('id')->where('user_id', $userId);

        if ($shopId !== null) {
            // Compare the route value without casting arbitrary input to PostgreSQL bigint.
            if (filter_var($shopId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
                return false;
            }
            $shops->where('id', $shopId);
        }

        return $shops->get(1)->getRowArray() !== null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $response->noCache();
    }
}
