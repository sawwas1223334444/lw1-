<?php

namespace App\Controller;

use App\Entity\Book;
use App\Entity\User;
use App\Entity\Order;
use App\Repository\UserRepository;
use App\Repository\BookRepository;
use App\Repository\OrderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class BookController extends AbstractController
{
    #[Route('/book', name: 'app_book')]
    public function index(
        UserRepository $userRepository,
        BookRepository $bookRepository,
        OrderRepository $orderRepository
    ): Response {
        // 1. Список людей и количество заказов
        $usersWithOrderCount = $userRepository->findUsersWithOrderCount();
        
        // 2. Топ-3 клиентов по потраченным деньгам
        $topCustomers = $userRepository->findTopCustomersBySpentMoney(3);
        
        // 3. Средняя сумма покупки
        $averageOrderValue = $orderRepository->findAverageOrderValue();
        
        // 4. Самая дорогая книга
        $mostExpensiveBook = $bookRepository->findMostExpensiveBook();

        return $this->render('book/index.html.twig', [
            'users_with_order_count' => $usersWithOrderCount,
            'top_customers' => $topCustomers,
            'average_order_value' => $averageOrderValue,
            'most_expensive_book' => $mostExpensiveBook,
        ]);
    }
}