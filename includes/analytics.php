<?php
// includes/analytics.php

class AnalyticsSystem {
    private $db;
    
    public function __construct() {
        require_once 'config/database.php';
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    // Registrar visualização de página
    public function trackPageView($page, $user_id = null, $session_id = null) {
        try {
            $ip_address = $_SERVER['REMOTE_ADDR'];
            $user_agent = $_SERVER['HTTP_USER_AGENT'];
            $referrer = $_SERVER['HTTP_REFERER'] ?? null;
            
            $query = "INSERT INTO page_views 
                     (page, user_id, session_id, ip_address, user_agent, referrer, viewed_at) 
                     VALUES (:page, :user_id, :session_id, :ip_address, :user_agent, :referrer, NOW())";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':page', $page);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':session_id', $session_id);
            $stmt->bindParam(':ip_address', $ip_address);
            $stmt->bindParam(':user_agent', $user_agent);
            $stmt->bindParam(':referrer', $referrer);
            
            return $stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Erro ao registrar visualização: " . $e->getMessage());
            return false;
        }
    }
    
    // Registrar evento
    public function trackEvent($event_type, $event_data = null, $user_id = null) {
        try {
            $data_json = $event_data ? json_encode($event_data) : null;
            
            $query = "INSERT INTO events 
                     (event_type, user_id, event_data, created_at) 
                     VALUES (:event_type, :user_id, :event_data, NOW())";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':event_type', $event_type);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':event_data', $data_json);
            
            return $stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Erro ao registrar evento: " . $e->getMessage());
            return false;
        }
    }
    
    // Obter estatísticas do site
    public function getSiteStats($start_date = null, $end_date = null) {
        try {
            $where = [];
            $params = [];
            
            if ($start_date) {
                $where[] = "DATE(created_at) >= :start_date";
                $params[':start_date'] = $start_date;
            }
            
            if ($end_date) {
                $where[] = "DATE(created_at) <= :end_date";
                $params[':end_date'] = $end_date;
            }
            
            $where_clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
            
            // Visitantes únicos
            $query = "SELECT COUNT(DISTINCT ip_address) as unique_visitors 
                     FROM page_views $where_clause";
            $stmt = $this->db->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            $unique_visitors = $stmt->fetch(PDO::FETCH_ASSOC)['unique_visitors'];
            
            // Visualizações totais
            $query = "SELECT COUNT(*) as total_views 
                     FROM page_views $where_clause";
            $stmt = $this->db->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            $total_views = $stmt->fetch(PDO::FETCH_ASSOC)['total_views'];
            
            // Usuários registrados
            $query = "SELECT COUNT(*) as total_users FROM usuarios WHERE verificado = TRUE";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $total_users = $stmt->fetch(PDO::FETCH_ASSOC)['total_users'];
            
            // Vendedores ativos
            $query = "SELECT COUNT(*) as active_sellers 
                     FROM lojas WHERE status = 'ativo'";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $active_sellers = $stmt->fetch(PDO::FETCH_ASSOC)['active_sellers'];
            
            // Produtos ativos
            $query = "SELECT COUNT(*) as active_products 
                     FROM produtos WHERE status = 'ativo'";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $active_products = $stmt->fetch(PDO::FETCH_ASSOC)['active_products'];
            
            // Pedidos totais
            $query = "SELECT COUNT(*) as total_orders FROM pedidos $where_clause";
            $stmt = $this->db->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            $total_orders = $stmt->fetch(PDO::FETCH_ASSOC)['total_orders'];
            
            // Receita total
            $query = "SELECT SUM(total) as total_revenue FROM pedidos $where_clause";
            $stmt = $this->db->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            $total_revenue = $stmt->fetch(PDO::FETCH_ASSOC)['total_revenue'] ?? 0;
            
            return [
                'unique_visitors' => $unique_visitors,
                'total_views' => $total_views,
                'total_users' => $total_users,
                'active_sellers' => $active_sellers,
                'active_products' => $active_products,
                'total_orders' => $total_orders,
                'total_revenue' => $total_revenue,
                'avg_order_value' => $total_orders > 0 ? $total_revenue / $total_orders : 0
            ];
            
        } catch (PDOException $e) {
            error_log("Erro ao obter estatísticas: " . $e->getMessage());
            return [];
        }
    }
    
    // Obter estatísticas do vendedor
    public function getSellerStats($seller_id, $start_date = null, $end_date = null) {
        try {
            $where = ["vendedor_id = :vendedor_id"];
            $params = [':vendedor_id' => $seller_id];
            
            if ($start_date) {
                $where[] = "DATE(created_at) >= :start_date";
                $params[':start_date'] = $start_date;
            }
            
            if ($end_date) {
                $where[] = "DATE(created_at) <= :end_date";
                $params[':end_date'] = $end_date;
            }
            
            $where_clause = 'WHERE ' . implode(' AND ', $where);
            
            // Total de pedidos
            $query = "SELECT COUNT(*) as total_orders FROM pedidos $where_clause";
            $stmt = $this->db->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            $total_orders = $stmt->fetch(PDO::FETCH_ASSOC)['total_orders'];
            
            // Receita total
            $query = "SELECT SUM(total) as total_revenue FROM pedidos $where_clause";
            $stmt = $this->db->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            $total_revenue = $stmt->fetch(PDO::FETCH_ASSOC)['total_revenue'] ?? 0;
            
            // Produtos vendidos
            $query = "SELECT SUM(pi.quantidade) as items_sold
                     FROM pedido_itens pi
                     JOIN pedidos p ON pi.pedido_id = p.id
                     $where_clause";
            $stmt = $this->db->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            $items_sold = $stmt->fetch(PDO::FETCH_ASSOC)['items_sold'] ?? 0;
            
            // Clientes únicos
            $query = "SELECT COUNT(DISTINCT usuario_id) as unique_customers 
                     FROM pedidos $where_clause";
            $stmt = $this->db->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            $unique_customers = $stmt->fetch(PDO::FETCH_ASSOC)['unique_customers'];
            
            // Produtos mais vendidos
            $query = "SELECT p.nome, SUM(pi.quantidade) as quantity_sold, SUM(pi.total) as revenue
                     FROM pedido_itens pi
                     JOIN produtos p ON pi.produto_id = p.id
                     JOIN pedidos pe ON pi.pedido_id = pe.id
                     WHERE pe.vendedor_id = :seller_id
                     GROUP BY p.id
                     ORDER BY quantity_sold DESC
                     LIMIT 10";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':seller_id', $seller_id);
            $stmt->execute();
            $top_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Vendas por status
            $query = "SELECT status, COUNT(*) as count, SUM(total) as revenue
                     FROM pedidos
                     WHERE vendedor_id = :seller_id
                     GROUP BY status";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':seller_id', $seller_id);
            $stmt->execute();
            $sales_by_status = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'total_orders' => $total_orders,
                'total_revenue' => $total_revenue,
                'items_sold' => $items_sold,
                'unique_customers' => $unique_customers,
                'avg_order_value' => $total_orders > 0 ? $total_revenue / $total_orders : 0,
                'top_products' => $top_products,
                'sales_by_status' => $sales_by_status
            ];
            
        } catch (PDOException $e) {
            error_log("Erro ao obter estatísticas do vendedor: " . $e->getMessage());
            return [];
        }
    }
    
    // Obter relatório de vendas por período
    public function getSalesReport($period = 'daily', $start_date = null, $end_date = null) {
        try {
            $date_format = '';
            $group_by = '';
            
            switch ($period) {
                case 'hourly':
                    $date_format = 'DATE_FORMAT(created_at, "%Y-%m-%d %H:00")';
                    $group_by = 'DATE_FORMAT(created_at, "%Y-%m-%d %H")';
                    break;
                case 'daily':
                    $date_format = 'DATE(created_at)';
                    $group_by = 'DATE(created_at)';
                    break;
                case 'weekly':
                    $date_format = 'YEARWEEK(created_at)';
                    $group_by = 'YEARWEEK(created_at)';
                    break;
                case 'monthly':
                    $date_format = 'DATE_FORMAT(created_at, "%Y-%m")';
                    $group_by = 'DATE_FORMAT(created_at, "%Y-%m")';
                    break;
                case 'yearly':
                    $date_format = 'YEAR(created_at)';
                    $group_by = 'YEAR(created_at)';
                    break;
                default:
                    $date_format = 'DATE(created_at)';
                    $group_by = 'DATE(created_at)';
            }
            
            $where = [];
            $params = [];
            
            if ($start_date) {
                $where[] = "created_at >= :start_date";
                $params[':start_date'] = $start_date;
            }
            
            if ($end_date) {
                $where[] = "created_at <= :end_date";
                $params[':end_date'] = $end_date;
            }
            
            $where_clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
            
            $query = "SELECT 
                         $date_format as period,
                         COUNT(*) as order_count,
                         SUM(total) as revenue,
                         AVG(total) as avg_order_value,
                         COUNT(DISTINCT usuario_id) as unique_customers
                      FROM pedidos 
                      $where_clause
                      GROUP BY $group_by
                      ORDER BY period";
            
            $stmt = $this->db->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Erro ao obter relatório de vendas: " . $e->getMessage());
            return [];
        }
    }
    
    // Obter relatório de produtos
    public function getProductsReport($start_date = null, $end_date = null) {
        try {
            $where = [];
            $params = [];
            
            if ($start_date) {
                $where[] = "p.created_at >= :start_date";
                $params[':start_date'] = $start_date;
            }
            
            if ($end_date) {
                $where[] = "p.created_at <= :end_date";
                $params[':end_date'] = $end_date;
            }
            
            $where_clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
            
            $query = "SELECT 
                         p.id,
                         p.nome,
                         p.preco,
                         p.quantidade as stock,
                         p.avaliacao,
                         p.total_avaliacoes,
                         p.visualizacoes,
                         c.nome as categoria,
                         u.nome_completo as vendedor,
                         COALESCE(SUM(pi.quantidade), 0) as quantidade_vendida,
                         COALESCE(SUM(pi.total), 0) as receita_total
                      FROM produtos p
                      LEFT JOIN categorias c ON p.categoria_id = c.id
                      LEFT JOIN usuarios u ON p.vendedor_id = u.id
                      LEFT JOIN pedido_itens pi ON p.id = pi.produto_id
                      LEFT JOIN pedidos pe ON pi.pedido_id = pe.id
                      $where_clause
                      GROUP BY p.id
                      ORDER BY receita_total DESC";
            
            $stmt = $this->db->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Erro ao obter relatório de produtos: " . $e->getMessage());
            return [];
        }
    }
    
    // Obter análise de clientes
    public function getCustomerAnalysis($start_date = null, $end_date = null) {
        try {
            $where = [];
            $params = [];
            
            if ($start_date) {
                $where[] = "p.created_at >= :start_date";
                $params[':start_date'] = $start_date;
            }
            
            if ($end_date) {
                $where[] = "p.created_at <= :end_date";
                $params[':end_date'] = $end_date;
            }
            
            $where_clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
            
            // Clientes principais
            $query = "SELECT 
                         u.id,
                         u.nome_completo,
                         u.email,
                         u.telefone,
                         u.criado_em as data_registro,
                         COUNT(p.id) as total_pedidos,
                         SUM(p.total) as total_gasto,
                         MAX(p.criado_em) as ultima_compra
                      FROM usuarios u
                      LEFT JOIN pedidos p ON u.id = p.usuario_id
                      $where_clause
                      GROUP BY u.id
                      HAVING total_pedidos > 0
                      ORDER BY total_gasto DESC
                      LIMIT 20";
            
            $stmt = $this->db->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            $top_customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Distribuição por localização
            $query = "SELECT 
                         provincia,
                         COUNT(DISTINCT u.id) as total_clientes,
                         COUNT(p.id) as total_pedidos,
                         SUM(p.total) as receita_total
                      FROM usuarios u
                      LEFT JOIN pedidos p ON u.id = p.usuario_id
                      WHERE u.provincia IS NOT NULL AND u.provincia != ''
                      $where_clause
                      GROUP BY provincia
                      ORDER BY receita_total DESC";
            
            $stmt = $this->db->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            $location_distribution = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Comportamento de compra
            $query = "SELECT 
                         AVG(total) as avg_order_value,
                         AVG(DATEDIFF(NOW(), u.criado_em)) as avg_customer_age,
                         COUNT(DISTINCT u.id) / COUNT(DISTINCT p.id) as avg_orders_per_customer
                      FROM usuarios u
                      LEFT JOIN pedidos p ON u.id = p.usuario_id
                      $where_clause";
            
            $stmt = $this->db->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            $purchase_behavior = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return [
                'top_customers' => $top_customers,
                'location_distribution' => $location_distribution,
                'purchase_behavior' => $purchase_behavior
            ];
            
        } catch (PDOException $e) {
            error_log("Erro ao obter análise de clientes: " . $e->getMessage());
            return [];
        }
    }
    
    // Obter análise de tráfego
    public function getTrafficAnalysis($start_date = null, $end_date = null) {
        try {
            $where = [];
            $params = [];
            
            if ($start_date) {
                $where[] = "viewed_at >= :start_date";
                $params[':start_date'] = $start_date;
            }
            
            if ($end_date) {
                $where[] = "viewed_at <= :end_date";
                $params[':end_date'] = $end_date;
            }
            
            $where_clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
            
            // Páginas mais visitadas
            $query = "SELECT 
                         page,
                         COUNT(*) as views,
                         COUNT(DISTINCT ip_address) as unique_visitors
                      FROM page_views
                      $where_clause
                      GROUP BY page
                      ORDER BY views DESC
                      LIMIT 20";
            
            $stmt = $this->db->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            $top_pages = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Fontes de tráfego
            $query = "SELECT 
                         CASE 
                             WHEN referrer IS NULL THEN 'Direct'
                             WHEN referrer LIKE '%google.%' THEN 'Google'
                             WHEN referrer LIKE '%facebook.%' THEN 'Facebook'
                             WHEN referrer LIKE '%instagram.%' THEN 'Instagram'
                             WHEN referrer LIKE '%whatsapp.%' THEN 'WhatsApp'
                             ELSE 'Other'
                         END as source,
                         COUNT(*) as visits,
                         COUNT(DISTINCT ip_address) as unique_visitors
                      FROM page_views
                      $where_clause
                      GROUP BY source
                      ORDER BY visits DESC";
            
            $stmt = $this->db->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            $traffic_sources = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Dispositivos
            $query = "SELECT 
                         CASE 
                             WHEN user_agent LIKE '%Mobile%' THEN 'Mobile'
                             WHEN user_agent LIKE '%Tablet%' THEN 'Tablet'
                             ELSE 'Desktop'
                         END as device,
                         COUNT(*) as visits
                      FROM page_views
                      $where_clause
                      GROUP BY device
                      ORDER BY visits DESC";
            
            $stmt = $this->db->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            $device_usage = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Horário de pico
            $query = "SELECT 
                         HOUR(viewed_at) as hour,
                         COUNT(*) as visits
                      FROM page_views
                      $where_clause
                      GROUP BY HOUR(viewed_at)
                      ORDER BY hour";
            
            $stmt = $this->db->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            $peak_hours = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'top_pages' => $top_pages,
                'traffic_sources' => $traffic_sources,
                'device_usage' => $device_usage,
                'peak_hours' => $peak_hours
            ];
            
        } catch (PDOException $e) {
            error_log("Erro ao obter análise de tráfego: " . $e->getMessage());
            return [];
        }
    }
    
    // Exportar relatório para CSV
    public function exportReportToCSV($report_type, $start_date = null, $end_date = null) {
        try {
            $data = [];
            $filename = '';
            
            switch ($report_type) {
                case 'sales':
                    $data = $this->getSalesReport('daily', $start_date, $end_date);
                    $filename = 'relatorio_vendas_' . date('Y-m-d') . '.csv';
                    break;
                    
                case 'products':
                    $data = $this->getProductsReport($start_date, $end_date);
                    $filename = 'relatorio_produtos_' . date('Y-m-d') . '.csv';
                    break;
                    
                case 'customers':
                    $analysis = $this->getCustomerAnalysis($start_date, $end_date);
                    $data = $analysis['top_customers'];
                    $filename = 'relatorio_clientes_' . date('Y-m-d') . '.csv';
                    break;
                    
                case 'traffic':
                    $analysis = $this->getTrafficAnalysis($start_date, $end_date);
                    $data = $analysis['top_pages'];
                    $filename = 'relatorio_trafego_' . date('Y-m-d') . '.csv';
                    break;
            }
            
            if (empty($data)) {
                return false;
            }
            
            // Criar CSV
            $output = fopen('php://output', 'w');
            
            // Headers
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            
            // Colunas
            $columns = array_keys($data[0]);
            fputcsv($output, $columns);
            
            // Dados
            foreach ($data as $row) {
                fputcsv($output, $row);
            }
            
            fclose($output);
            return true;
            
        } catch (PDOException $e) {
            error_log("Erro ao exportar relatório: " . $e->getMessage());
            return false;
        }
    }
    
    // Obter métricas em tempo real
    public function getRealTimeMetrics() {
        try {
            // Pedidos hoje
            $query = "SELECT COUNT(*) as orders_today, 
                             SUM(total) as revenue_today 
                      FROM pedidos 
                      WHERE DATE(created_at) = CURDATE()";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $today_stats = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Usuários online (últimos 5 minutos)
            $query = "SELECT COUNT(DISTINCT session_id) as users_online 
                      FROM page_views 
                      WHERE viewed_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $online_users = $stmt->fetch(PDO::FETCH_ASSOC)['users_online'];
            
            // Produtos com estoque baixo
            $query = "SELECT COUNT(*) as low_stock_products 
                      FROM produtos 
                      WHERE quantidade <= 10 AND quantidade > 0 AND status = 'ativo'";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $low_stock = $stmt->fetch(PDO::FETCH_ASSOC)['low_stock_products'];
            
            // Pedidos pendentes
            $query = "SELECT COUNT(*) as pending_orders 
                      FROM pedidos 
                      WHERE status = 'pendente'";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $pending_orders = $stmt->fetch(PDO::FETCH_ASSOC)['pending_orders'];
            
            return [
                'orders_today' => $today_stats['orders_today'] ?? 0,
                'revenue_today' => $today_stats['revenue_today'] ?? 0,
                'users_online' => $online_users,
                'low_stock_products' => $low_stock,
                'pending_orders' => $pending_orders
            ];
            
        } catch (PDOException $e) {
            error_log("Erro ao obter métricas em tempo real: " . $e->getMessage());
            return [];
        }
    }
}

// Dashboard analytics
class DashboardAnalytics {
    private $analytics;
    
    public function __construct() {
        $this->analytics = new AnalyticsSystem();
    }
    
    // Obter dados para dashboard admin
    public function getAdminDashboardData() {
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $last_week = date('Y-m-d', strtotime('-7 days'));
        $last_month = date('Y-m-d', strtotime('-30 days'));
        
        // Estatísticas gerais
        $site_stats = $this->analytics->getSiteStats();
        
        // Estatísticas de hoje vs ontem
        $today_stats = $this->analytics->getSiteStats($today, $today);
        $yesterday_stats = $this->analytics->getSiteStats($yesterday, $yesterday);
        
        // Vendas por período
        $sales_trend = $this->analytics->getSalesReport('daily', $last_week, $today);
        
        // Análise de tráfego
        $traffic_analysis = $this->analytics->getTrafficAnalysis($last_week, $today);
        
        // Produtos mais vendidos
        $top_products = $this->analytics->getProductsReport($last_week, $today);
        $top_products = array_slice($top_products, 0, 5);
        
        // Clientes principais
        $customer_analysis = $this->analytics->getCustomerAnalysis($last_month, $today);
        $top_customers = array_slice($customer_analysis['top_customers'], 0, 5);
        
        // Métricas em tempo real
        $realtime_metrics = $this->analytics->getRealTimeMetrics();
        
        // Calcular crescimento
        $revenue_growth = $yesterday_stats['total_revenue'] > 0 
            ? (($today_stats['total_revenue'] - $yesterday_stats['total_revenue']) / $yesterday_stats['total_revenue']) * 100
            : 0;
            
        $orders_growth = $yesterday_stats['total_orders'] > 0 
            ? (($today_stats['total_orders'] - $yesterday_stats['total_orders']) / $yesterday_stats['total_orders']) * 100
            : 0;
            
        $visitors_growth = $yesterday_stats['unique_visitors'] > 0 
            ? (($today_stats['unique_visitors'] - $yesterday_stats['unique_visitors']) / $yesterday_stats['unique_visitors']) * 100
            : 0;
        
        return [
            'overview' => [
                'total_revenue' => $site_stats['total_revenue'],
                'total_orders' => $site_stats['total_orders'],
                'total_users' => $site_stats['total_users'],
                'active_products' => $site_stats['active_products'],
                'active_sellers' => $site_stats['active_sellers'],
                'avg_order_value' => $site_stats['avg_order_value']
            ],
            
            'today_stats' => [
                'revenue' => $today_stats['total_revenue'],
                'orders' => $today_stats['total_orders'],
                'visitors' => $today_stats['unique_visitors'],
                'revenue_growth' => round($revenue_growth, 2),
                'orders_growth' => round($orders_growth, 2),
                'visitors_growth' => round($visitors_growth, 2)
            ],
            
            'sales_trend' => $sales_trend,
            'traffic_analysis' => $traffic_analysis,
            'top_products' => $top_products,
            'top_customers' => $top_customers,
            'realtime_metrics' => $realtime_metrics
        ];
    }
    
    // Obter dados para dashboard do vendedor
    public function getSellerDashboardData($seller_id) {
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $last_week = date('Y-m-d', strtotime('-7 days'));
        $last_month = date('Y-m-d', strtotime('-30 days'));
        
        // Estatísticas do vendedor
        $seller_stats = $this->analytics->getSellerStats($seller_id, $last_month, $today);
        
        // Estatísticas de hoje vs ontem
        $today_stats = $this->analytics->getSellerStats($seller_id, $today, $today);
        $yesterday_stats = $this->analytics->getSellerStats($seller_id, $yesterday, $yesterday);
        
        // Vendas por período
        $sales_trend = $this->getSellerSalesTrend($seller_id, $last_week, $today);
        
        // Produtos mais vendidos
        $top_products = array_slice($seller_stats['top_products'] ?? [], 0, 5);
        
        // Calcular crescimento
        $revenue_growth = isset($yesterday_stats['total_revenue']) && $yesterday_stats['total_revenue'] > 0 
            ? (($today_stats['total_revenue'] - $yesterday_stats['total_revenue']) / $yesterday_stats['total_revenue']) * 100
            : 0;
            
        $orders_growth = isset($yesterday_stats['total_orders']) && $yesterday_stats['total_orders'] > 0 
            ? (($today_stats['total_orders'] - $yesterday_stats['total_orders']) / $yesterday_stats['total_orders']) * 100
            : 0;
        
        return [
            'overview' => [
                'total_revenue' => $seller_stats['total_revenue'] ?? 0,
                'total_orders' => $seller_stats['total_orders'] ?? 0,
                'items_sold' => $seller_stats['items_sold'] ?? 0,
                'unique_customers' => $seller_stats['unique_customers'] ?? 0,
                'avg_order_value' => $seller_stats['avg_order_value'] ?? 0
            ],
            
            'today_stats' => [
                'revenue' => $today_stats['total_revenue'] ?? 0,
                'orders' => $today_stats['total_orders'] ?? 0,
                'revenue_growth' => round($revenue_growth, 2),
                'orders_growth' => round($orders_growth, 2)
            ],
            
            'sales_trend' => $sales_trend,
            'top_products' => $top_products,
            'sales_by_status' => $seller_stats['sales_by_status'] ?? []
        ];
    }
    
    // Obter tendência de vendas do vendedor
    private function getSellerSalesTrend($seller_id, $start_date, $end_date) {
        try {
            $query = "SELECT 
                         DATE(created_at) as date,
                         COUNT(*) as order_count,
                         SUM(total) as revenue
                      FROM pedidos 
                      WHERE vendedor_id = :seller_id 
                        AND created_at >= :start_date 
                        AND created_at <= :end_date
                      GROUP BY DATE(created_at)
                      ORDER BY date";
            
            $stmt = $this->analytics->db->prepare($query);
            $stmt->bindParam(':seller_id', $seller_id);
            $stmt->bindParam(':start_date', $start_date);
            $stmt->bindParam(':end_date', $end_date);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Erro ao obter tendência de vendas: " . $e->getMessage());
            return [];
        }
    }
}

// Sistema de previsões
class ForecastingSystem {
    private $analytics;
    
    public function __construct() {
        $this->analytics = new AnalyticsSystem();
    }
    
    // Prever vendas para próximo período
    public function forecastSales($periods = 7) {
        try {
            // Obter dados históricos
            $end_date = date('Y-m-d');
            $start_date = date('Y-m-d', strtotime("-" . ($periods * 3) . " days"));
            
            $historical_data = $this->analytics->getSalesReport('daily', $start_date, $end_date);
            
            if (empty($historical_data)) {
                return [];
            }
            
            // Preparar dados para previsão
            $dates = [];
            $values = [];
            
            foreach ($historical_data as $row) {
                $dates[] = $row['period'];
                $values[] = (float) $row['revenue'];
            }
            
            // Aplicar média móvel simples
            $forecast = $this->simpleMovingAverage($values, $periods);
            
            // Gerar datas futuras
            $forecast_dates = [];
            $last_date = end($dates);
            
            for ($i = 1; $i <= $periods; $i++) {
                $forecast_dates[] = date('Y-m-d', strtotime($last_date . " + $i days"));
            }
            
            // Combinar resultados
            $result = [];
            for ($i = 0; $i < $periods; $i++) {
                $result[] = [
                    'date' => $forecast_dates[$i],
                    'forecast' => $forecast[$i] ?? 0,
                    'confidence' => 0.7 // Nível de confiança
                ];
            }
            
            return $result;
            
        } catch (Exception $e) {
            error_log("Erro na previsão de vendas: " . $e->getMessage());
            return [];
        }
    }
    
    // Média móvel simples
    private function simpleMovingAverage($data, $periods) {
        $forecast = [];
        $n = count($data);
        
        if ($n < $periods) {
            return $forecast;
        }
        
        // Calcular média dos últimos períodos
        $last_values = array_slice($data, -$periods);
        $average = array_sum($last_values) / $periods;
        
        // Projetar para períodos futuros
        for ($i = 0; $i < $periods; $i++) {
            $forecast[] = $average * (1 + ($i * 0.01)); // Pequeno crescimento
        }
        
        return $forecast;
    }
    
    // Prever demanda por produto
    public function forecastProductDemand($product_id, $periods = 30) {
        try {
            $query = "SELECT 
                         DATE(pe.created_at) as date,
                         SUM(pi.quantidade) as quantity_sold
                      FROM pedido_itens pi
                      JOIN pedidos pe ON pi.pedido_id = pe.id
                      WHERE pi.produto_id = :product_id
                        AND pe.created_at >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
                      GROUP BY DATE(pe.created_at)
                      ORDER BY date";
            
            $stmt = $this->analytics->db->prepare($query);
            $stmt->bindParam(':product_id', $product_id);
            $stmt->execute();
            
            $historical_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($historical_data)) {
                return [];
            }
            
            // Preparar dados
            $quantities = [];
            foreach ($historical_data as $row) {
                $quantities[] = (int) $row['quantity_sold'];
            }
            
            // Calcular média diária
            $avg_daily = array_sum($quantities) / count($quantities);
            
            // Prever demanda futura
            $forecast = [];
            for ($i = 1; $i <= $periods; $i++) {
                $forecast[] = [
                    'day' => $i,
                    'forecast_quantity' => round($avg_daily),
                    'min_quantity' => round($avg_daily * 0.8),
                    'max_quantity' => round($avg_daily * 1.2)
                ];
            }
            
            return $forecast;
            
        } catch (PDOException $e) {
            error_log("Erro na previsão de demanda: " . $e->getMessage());
            return [];
        }
    }
}

// Sistema de recomendações
class RecommendationSystem {
    private $analytics;
    
    public function __construct() {
        $this->analytics = new AnalyticsSystem();
    }
    
    // Recomendar produtos baseado em histórico
    public function recommendProducts($user_id, $limit = 10) {
        try {
            // Obter histórico de compras do usuário
            $query = "SELECT DISTINCT p.categoria_id 
                      FROM pedido_itens pi
                      JOIN produtos p ON pi.produto_id = p.id
                      JOIN pedidos pe ON pi.pedido_id = pe.id
                      WHERE pe.usuario_id = :user_id
                      LIMIT 5";
            
            $stmt = $this->analytics->db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            $user_categories = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
            
            // Obter produtos populares nessas categorias
            $recommendations = [];
            
            if (!empty($user_categories)) {
                $placeholders = implode(',', array_fill(0, count($user_categories), '?'));
                
                $query = "SELECT p.*, 
                                 (SELECT imagem_url FROM produto_imagens 
                                  WHERE produto_id = p.id AND principal = 1 LIMIT 1) as imagem_principal
                          FROM produtos p
                          WHERE p.categoria_id IN ($placeholders)
                            AND p.status = 'ativo'
                            AND p.id NOT IN (
                                SELECT DISTINCT pi.produto_id 
                                FROM pedido_itens pi
                                JOIN pedidos pe ON pi.pedido_id = pe.id
                                WHERE pe.usuario_id = ?
                            )
                          ORDER BY p.avaliacao DESC, p.visualizacoes DESC
                          LIMIT ?";
                
                $params = array_merge($user_categories, [$user_id, $limit]);
                $stmt = $this->analytics->db->prepare($query);
                $stmt->execute($params);
                
                $recommendations = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
            
            // Se não houver recomendações suficientes, adicionar produtos populares
            if (count($recommendations) < $limit) {
                $additional_limit = $limit - count($recommendations);
                
                $query = "SELECT p.*, 
                                 (SELECT imagem_url FROM produto_imagens 
                                  WHERE produto_id = p.id AND principal = 1 LIMIT 1) as imagem_principal
                          FROM produtos p
                          WHERE p.status = 'ativo'
                            AND p.id NOT IN (
                                SELECT DISTINCT pi.produto_id 
                                FROM pedido_itens pi
                                JOIN pedidos pe ON pi.pedido_id = pe.id
                                WHERE pe.usuario_id = ?
                            )
                          ORDER BY p.visualizacoes DESC, p.avaliacao DESC
                          LIMIT ?";
                
                $stmt = $this->analytics->db->prepare($query);
                $stmt->bindParam(1, $user_id);
                $stmt->bindParam(2, $additional_limit, PDO::PARAM_INT);
                $stmt->execute();
                
                $additional = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $recommendations = array_merge($recommendations, $additional);
            }
            
            return $recommendations;
            
        } catch (PDOException $e) {
            error_log("Erro no sistema de recomendações: " . $e->getMessage());
            return [];
        }
    }
    
    // Recomendar produtos relacionados
    public function getRelatedProducts($product_id, $limit = 6) {
        try {
            // Obter categoria do produto
            $query = "SELECT categoria_id FROM produtos WHERE id = :product_id";
            $stmt = $this->analytics->db->prepare($query);
            $stmt->bindParam(':product_id', $product_id);
            $stmt->execute();
            $category_id = $stmt->fetchColumn();
            
            if (!$category_id) {
                return [];
            }
            
            // Obter produtos da mesma categoria
            $query = "SELECT p.*, 
                             (SELECT imagem_url FROM produto_imagens 
                              WHERE produto_id = p.id AND principal = 1 LIMIT 1) as imagem_principal
                      FROM produtos p
                      WHERE p.categoria_id = :category_id
                        AND p.id != :product_id
                        AND p.status = 'ativo'
                      ORDER BY RAND()
                      LIMIT :limit";
            
            $stmt = $this->analytics->db->prepare($query);
            $stmt->bindParam(':category_id', $category_id);
            $stmt->bindParam(':product_id', $product_id);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Erro ao obter produtos relacionados: " . $e->getMessage());
            return [];
        }
    }
    
    // Obter produtos frequentemente comprados juntos
    public function getFrequentlyBoughtTogether($product_id, $limit = 4) {
        try {
            $query = "SELECT 
                         p2.id,
                         p2.nome,
                         p2.preco,
                         (SELECT imagem_url FROM produto_imagens 
                          WHERE produto_id = p2.id AND principal = 1 LIMIT 1) as imagem_principal,
                         COUNT(*) as frequency
                      FROM pedido_itens pi1
                      JOIN pedido_itens pi2 ON pi1.pedido_id = pi2.pedido_id
                      JOIN produtos p2 ON pi2.produto_id = p2.id
                      WHERE pi1.produto_id = :product_id
                        AND pi2.produto_id != :product_id
                        AND p2.status = 'ativo'
                      GROUP BY p2.id
                      ORDER BY frequency DESC
                      LIMIT :limit";
            
            $stmt = $this->analytics->db->prepare($query);
            $stmt->bindParam(':product_id', $product_id);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Erro ao obter produtos comprados juntos: " . $e->getMessage());
            return [];
        }
    }
}

// Inicializar sistemas
$analytics_system = new AnalyticsSystem();
$dashboard_analytics = new DashboardAnalytics();
$forecasting_system = new ForecastingSystem();
$recommendation_system = new RecommendationSystem();
?>