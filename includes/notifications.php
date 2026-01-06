<?php
// includes/notifications.php

class NotificationSystem {
    private $db;
    
    public function __construct() {
        require_once 'config/database.php';
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    // Enviar notificação
    public function send($user_id, $type, $title, $message, $data = null) {
        try {
            $query = "INSERT INTO notificacoes 
                     (usuario_id, tipo, titulo, mensagem, dados, lida, criado_em) 
                     VALUES (:usuario_id, :tipo, :titulo, :mensagem, :dados, FALSE, NOW())";
            
            $stmt = $this->db->prepare($query);
            
            $dados_json = $data ? json_encode($data) : null;
            
            $stmt->bindParam(':usuario_id', $user_id);
            $stmt->bindParam(':tipo', $type);
            $stmt->bindParam(':titulo', $title);
            $stmt->bindParam(':mensagem', $message);
            $stmt->bindParam(':dados', $dados_json);
            
            if ($stmt->execute()) {
                // Enviar notificação em tempo real (WebSocket)
                $this->sendRealTimeNotification($user_id, [
                    'type' => $type,
                    'title' => $title,
                    'message' => $message,
                    'data' => $data
                ]);
                
                return true;
            }
            
            return false;
            
        } catch (PDOException $e) {
            error_log("Erro ao enviar notificação: " . $e->getMessage());
            return false;
        }
    }
    
    // Notificação de novo pedido (para vendedor)
    public function sendNewOrderNotification($order_id, $seller_id) {
        try {
            $query = "SELECT numero_pedido FROM pedidos WHERE id = :order_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':order_id', $order_id);
            $stmt->execute();
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $title = "Novo Pedido Recebido";
            $message = "Você recebeu um novo pedido #" . $order['numero_pedido'];
            $data = [
                'order_id' => $order_id,
                'order_number' => $order['numero_pedido'],
                'action_url' => 'vendor/pedido.php?id=' . $order_id
            ];
            
            return $this->send($seller_id, 'order', $title, $message, $data);
            
        } catch (PDOException $e) {
            error_log("Erro ao enviar notificação de pedido: " . $e->getMessage());
            return false;
        }
    }
    
    // Notificação de atualização de pedido (para cliente)
    public function sendOrderUpdateNotification($order_id, $new_status) {
        try {
            $query = "SELECT usuario_id, numero_pedido FROM pedidos WHERE id = :order_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':order_id', $order_id);
            $stmt->execute();
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $status_messages = [
                'processando' => 'Seu pedido está sendo processado',
                'enviado' => 'Seu pedido foi enviado',
                'entregue' => 'Seu pedido foi entregue',
                'cancelado' => 'Seu pedido foi cancelado'
            ];
            
            $title = "Atualização do Pedido #" . $order['numero_pedido'];
            $message = $status_messages[$new_status] ?? 'Status do seu pedido foi atualizado';
            $data = [
                'order_id' => $order_id,
                'order_number' => $order['numero_pedido'],
                'new_status' => $new_status,
                'action_url' => 'pedido.php?id=' . $order_id
            ];
            
            return $this->send($order['usuario_id'], 'order_update', $title, $message, $data);
            
        } catch (PDOException $e) {
            error_log("Erro ao enviar notificação de atualização: " . $e->getMessage());
            return false;
        }
    }
    
    // Notificação de nova mensagem
    public function sendNewMessageNotification($sender_id, $receiver_id, $message_preview) {
        try {
            $query = "SELECT nome_completo FROM usuarios WHERE id = :sender_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':sender_id', $sender_id);
            $stmt->execute();
            $sender = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $title = "Nova Mensagem";
            $message = $sender['nome_completo'] . ": " . substr($message_preview, 0, 50) . "...";
            $data = [
                'sender_id' => $sender_id,
                'sender_name' => $sender['nome_completo'],
                'action_url' => 'mensagens.php?user=' . $sender_id
            ];
            
            return $this->send($receiver_id, 'message', $title, $message, $data);
            
        } catch (PDOException $e) {
            error_log("Erro ao enviar notificação de mensagem: " . $e->getMessage());
            return false;
        }
    }
    
    // Notificação de nova avaliação
    public function sendNewReviewNotification($review_id, $seller_id) {
        try {
            $query = "SELECT p.nome as produto_nome, u.nome_completo as cliente_nome 
                     FROM avaliacoes a
                     JOIN produtos p ON a.produto_id = p.id
                     JOIN usuarios u ON a.usuario_id = u.id
                     WHERE a.id = :review_id";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':review_id', $review_id);
            $stmt->execute();
            $review = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $title = "Nova Avaliação Recebida";
            $message = $review['cliente_nome'] . " avaliou seu produto: " . $review['produto_nome'];
            $data = [
                'review_id' => $review_id,
                'action_url' => 'vendor/avaliacoes.php'
            ];
            
            return $this->send($seller_id, 'review', $title, $message, $data);
            
        } catch (PDOException $e) {
            error_log("Erro ao enviar notificação de avaliação: " . $e->getMessage());
            return false;
        }
    }
    
    // Notificação de baixo estoque
    public function sendLowStockNotification($product_id, $seller_id, $current_stock) {
        try {
            $query = "SELECT nome FROM produtos WHERE id = :product_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':product_id', $product_id);
            $stmt->execute();
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $title = "Estoque Baixo";
            $message = "Produto '" . $product['nome'] . "' está com estoque baixo (" . $current_stock . " unidades)";
            $data = [
                'product_id' => $product_id,
                'current_stock' => $current_stock,
                'action_url' => 'vendor/editar-produto.php?id=' . $product_id
            ];
            
            return $this->send($seller_id, 'stock', $title, $message, $data);
            
        } catch (PDOException $e) {
            error_log("Erro ao enviar notificação de estoque: " . $e->getMessage());
            return false;
        }
    }
    
    // Obter notificações do usuário
    public function getUserNotifications($user_id, $limit = 20, $unread_only = false) {
        try {
            $where = "usuario_id = :usuario_id";
            if ($unread_only) {
                $where .= " AND lida = FALSE";
            }
            
            $query = "SELECT * FROM notificacoes 
                     WHERE $where 
                     ORDER BY criado_em DESC 
                     LIMIT :limit";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':usuario_id', $user_id);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Decodificar dados JSON
            foreach ($notifications as &$notification) {
                if ($notification['dados']) {
                    $notification['dados'] = json_decode($notification['dados'], true);
                }
            }
            
            return $notifications;
            
        } catch (PDOException $e) {
            error_log("Erro ao obter notificações: " . $e->getMessage());
            return [];
        }
    }
    
    // Marcar notificação como lida
    public function markAsRead($notification_id, $user_id) {
        try {
            $query = "UPDATE notificacoes SET lida = TRUE 
                     WHERE id = :notification_id AND usuario_id = :usuario_id";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':notification_id', $notification_id);
            $stmt->bindParam(':usuario_id', $user_id);
            
            return $stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Erro ao marcar notificação como lida: " . $e->getMessage());
            return false;
        }
    }
    
    // Marcar todas como lidas
    public function markAllAsRead($user_id) {
        try {
            $query = "UPDATE notificacoes SET lida = TRUE 
                     WHERE usuario_id = :usuario_id AND lida = FALSE";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':usuario_id', $user_id);
            
            return $stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Erro ao marcar todas como lidas: " . $e->getMessage());
            return false;
        }
    }
    
    // Obter contador de notificações não lidas
    public function getUnreadCount($user_id) {
        try {
            $query = "SELECT COUNT(*) as count FROM notificacoes 
                     WHERE usuario_id = :usuario_id AND lida = FALSE";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':usuario_id', $user_id);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] ?? 0;
            
        } catch (PDOException $e) {
            error_log("Erro ao obter contador de notificações: " . $e->getMessage());
            return 0;
        }
    }
    
    // Excluir notificação
    public function deleteNotification($notification_id, $user_id) {
        try {
            $query = "DELETE FROM notificacoes 
                     WHERE id = :notification_id AND usuario_id = :usuario_id";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':notification_id', $notification_id);
            $stmt->bindParam(':usuario_id', $user_id);
            
            return $stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Erro ao excluir notificação: " . $e->getMessage());
            return false;
        }
    }
    
    // Excluir notificações antigas
    public function cleanupOldNotifications($days = 30) {
        try {
            $query = "DELETE FROM notificacoes 
                     WHERE criado_em < DATE_SUB(NOW(), INTERVAL :days DAY)";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':days', $days, PDO::PARAM_INT);
            
            return $stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Erro ao limpar notificações antigas: " . $e->getMessage());
            return false;
        }
    }
    
    // Enviar notificação em tempo real (WebSocket)
    private function sendRealTimeNotification($user_id, $notification_data) {
        // Esta função seria integrada com um servidor WebSocket
        // Por enquanto, apenas registra no log
        
        $data = [
            'user_id' => $user_id,
            'notification' => $notification_data,
            'timestamp' => time()
        ];
        
        // Em produção, enviar via WebSocket
        // $this->sendViaWebSocket($user_id, $data);
        
        error_log("Notificação em tempo real enviada para usuário $user_id: " . 
                 json_encode($notification_data));
    }
}

// Email notifications
class EmailNotifier {
    private $smtp_host = 'smtp.gmail.com';
    private $smtp_port = 587;
    private $smtp_user = 'noreply@xhalunga.co.mz';
    private $smtp_pass = 'sua-senha';
    private $from_email = 'noreply@xhalunga.co.mz';
    private $from_name = 'Xhalunga Inc.';
    
    public function __construct($config = null) {
        if ($config) {
            foreach ($config as $key => $value) {
                if (property_exists($this, $key)) {
                    $this->$key = $value;
                }
            }
        }
    }
    
    // Enviar email genérico
    public function sendEmail($to, $subject, $body, $is_html = true) {
        try {
            $headers = [];
            $headers[] = 'MIME-Version: 1.0';
            $headers[] = 'Content-type: ' . ($is_html ? 'text/html; charset=utf-8' : 'text/plain; charset=utf-8');
            $headers[] = 'From: ' . $this->from_name . ' <' . $this->from_email . '>';
            $headers[] = 'Reply-To: ' . $this->from_email;
            $headers[] = 'X-Mailer: PHP/' . phpversion();
            
            $full_headers = implode("\r\n", $headers);
            
            if (mail($to, $subject, $body, $full_headers)) {
                return true;
            }
            
            return false;
            
        } catch (Exception $e) {
            error_log("Erro ao enviar email: " . $e->getMessage());
            return false;
        }
    }
    
    // Email de confirmação de registro
    public function sendRegistrationEmail($user_email, $user_name, $verification_token) {
        $subject = "Bem-vindo ao Xhalunga Inc. - Confirme sua conta";
        
        $verification_url = "https://xhalunga.co.mz/verificar.php?token=" . $verification_token;
        
        $body = $this->getEmailTemplate('registration', [
            'user_name' => $user_name,
            'verification_url' => $verification_url
        ]);
        
        return $this->sendEmail($user_email, $subject, $body);
    }
    
    // Email de recuperação de senha
    public function sendPasswordResetEmail($user_email, $user_name, $reset_token) {
        $subject = "Redefinição de Senha - Xhalunga Inc.";
        
        $reset_url = "https://xhalunga.co.mz/redefinir-senha.php?token=" . $reset_token;
        
        $body = $this->getEmailTemplate('password_reset', [
            'user_name' => $user_name,
            'reset_url' => $reset_url
        ]);
        
        return $this->sendEmail($user_email, $subject, $body);
    }
    
    // Email de confirmação de pedido
    public function sendOrderConfirmationEmail($user_email, $user_name, $order_data) {
        $subject = "Confirmação de Pedido #" . $order_data['order_number'];
        
        $order_url = "https://xhalunga.co.mz/pedido.php?id=" . $order_data['order_id'];
        
        $body = $this->getEmailTemplate('order_confirmation', [
            'user_name' => $user_name,
            'order_number' => $order_data['order_number'],
            'order_date' => $order_data['order_date'],
            'order_total' => $order_data['order_total'],
            'order_items' => $order_data['order_items'],
            'order_url' => $order_url
        ]);
        
        return $this->sendEmail($user_email, $subject, $body);
    }
    
    // Email de atualização de pedido
    public function sendOrderUpdateEmail($user_email, $user_name, $order_update) {
        $subject = "Atualização do Pedido #" . $order_update['order_number'];
        
        $order_url = "https://xhalunga.co.mz/pedido.php?id=" . $order_update['order_id'];
        
        $body = $this->getEmailTemplate('order_update', [
            'user_name' => $user_name,
            'order_number' => $order_update['order_number'],
            'new_status' => $order_update['new_status'],
            'update_message' => $order_update['message'],
            'order_url' => $order_url
        ]);
        
        return $this->sendEmail($user_email, $subject, $body);
    }
    
    // Obter template de email
    private function getEmailTemplate($template_name, $data) {
        $templates = [
            'registration' => '
                <!DOCTYPE html>
                <html>
                <head>
                    <meta charset="UTF-8">
                    <title>Confirmação de Registro</title>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: #4CAF50; color: white; padding: 20px; text-align: center; }
                        .content { padding: 30px; background: #f9f9f9; }
                        .button { display: inline-block; padding: 12px 30px; background: #4CAF50; 
                                 color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
                        .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
                    </style>
                </head>
                <body>
                    <div class="container">
                        <div class="header">
                            <h1>Bem-vindo ao Xhalunga Inc.</h1>
                        </div>
                        <div class="content">
                            <h2>Olá, {user_name}!</h2>
                            <p>Obrigado por se registrar no Xhalunga Inc., o maior marketplace de Moçambique.</p>
                            <p>Para completar seu registro, por favor confirme seu email clicando no botão abaixo:</p>
                            <p style="text-align: center;">
                                <a href="{verification_url}" class="button">Confirmar Email</a>
                            </p>
                            <p>Se o botão não funcionar, copie e cole este link no seu navegador:</p>
                            <p><a href="{verification_url}">{verification_url}</a></p>
                            <p>Este link expira em 24 horas.</p>
                        </div>
                        <div class="footer">
                            <p>© ' . date('Y') . ' Xhalunga Inc. Todos os direitos reservados.</p>
                            <p>Este email foi enviado automaticamente, por favor não responda.</p>
                        </div>
                    </div>
                </body>
                </html>
            ',
            
            'order_confirmation' => '
                <!DOCTYPE html>
                <html>
                <head>
                    <meta charset="UTF-8">
                    <title>Confirmação de Pedido</title>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: #4CAF50; color: white; padding: 20px; text-align: center; }
                        .content { padding: 30px; background: #f9f9f9; }
                        .order-details { background: white; padding: 20px; border-radius: 5px; margin: 20px 0; }
                        .order-item { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #eee; }
                        .total { font-weight: bold; font-size: 18px; text-align: right; margin-top: 20px; }
                        .button { display: inline-block; padding: 12px 30px; background: #4CAF50; 
                                 color: white; text-decoration: none; border-radius: 5px; }
                    </style>
                </head>
                <body>
                    <div class="container">
                        <div class="header">
                            <h1>Pedido Confirmado</h1>
                        </div>
                        <div class="content">
                            <h2>Olá, {user_name}!</h2>
                            <p>Seu pedido foi confirmado com sucesso. Abaixo estão os detalhes:</p>
                            
                            <div class="order-details">
                                <h3>Pedido #{order_number}</h3>
                                <p><strong>Data:</strong> {order_date}</p>
                                
                                <h4>Itens do Pedido:</h4>
                                {order_items}
                                
                                <div class="total">
                                    <strong>Total: MT {order_total}</strong>
                                </div>
                            </div>
                            
                            <p>Você pode acompanhar seu pedido através do seguinte link:</p>
                            <p style="text-align: center;">
                                <a href="{order_url}" class="button">Acompanhar Pedido</a>
                            </p>
                            
                            <p>Obrigado por comprar conosco!</p>
                        </div>
                    </div>
                </body>
                </html>
            '
        ];
        
        $template = $templates[$template_name] ?? $templates['registration'];
        
        // Substituir placeholders
        foreach ($data as $key => $value) {
            if ($key === 'order_items' && is_array($value)) {
                $items_html = '';
                foreach ($value as $item) {
                    $items_html .= '
                        <div class="order-item">
                            <span>' . htmlspecialchars($item['name']) . ' x ' . $item['quantity'] . '</span>
                            <span>MT ' . number_format($item['price'] * $item['quantity'], 2, ',', '.') . '</span>
                        </div>
                    ';
                }
                $template = str_replace('{order_items}', $items_html, $template);
            } else {
                $template = str_replace('{' . $key . '}', htmlspecialchars($value), $template);
            }
        }
        
        return $template;
    }
}

// SMS notifications (integração com API de SMS)
class SMSNotifier {
    private $api_key = 'sua-api-key';
    private $api_url = 'https://api.smsprovider.com/v1/send';
    
    public function sendSMS($phone_number, $message) {
        try {
            $data = [
                'api_key' => $this->api_key,
                'to' => $phone_number,
                'message' => $message,
                'sender_id' => 'Xhalunga'
            ];
            
            $ch = curl_init($this->api_url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/x-www-form-urlencoded'
            ]);
            
            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($http_code === 200) {
                $result = json_decode($response, true);
                return $result['success'] ?? false;
            }
            
            return false;
            
        } catch (Exception $e) {
            error_log("Erro ao enviar SMS: " . $e->getMessage());
            return false;
        }
    }
    
    // SMS de confirmação de pedido
    public function sendOrderConfirmationSMS($phone_number, $order_number) {
        $message = "Seu pedido #{$order_number} foi confirmado no Xhalunga Inc. Acompanhe em xhalunga.co.mz";
        return $this->sendSMS($phone_number, $message);
    }
    
    // SMS de atualização de pedido
    public function sendOrderUpdateSMS($phone_number, $order_number, $status) {
        $status_text = [
            'processando' => 'está sendo processado',
            'enviado' => 'foi enviado',
            'entregue' => 'foi entregue',
            'cancelado' => 'foi cancelado'
        ];
        
        $message = "Pedido #{$order_number} {$status_text[$status]}. Acompanhe em xhalunga.co.mz";
        return $this->sendSMS($phone_number, $message);
    }
}

// Sistema de notificações push (Firebase Cloud Messaging)
class PushNotifier {
    private $fcm_api_key = 'sua-chave-fcm';
    private $fcm_url = 'https://fcm.googleapis.com/fcm/send';
    
    public function sendPushNotification($device_tokens, $title, $body, $data = null) {
        try {
            $notification = [
                'title' => $title,
                'body' => $body,
                'sound' => 'default',
                'badge' => '1'
            ];
            
            $payload = [
                'registration_ids' => is_array($device_tokens) ? $device_tokens : [$device_tokens],
                'notification' => $notification,
                'data' => $data ?: []
            ];
            
            $headers = [
                'Authorization: key=' . $this->fcm_api_key,
                'Content-Type: application/json'
            ];
            
            $ch = curl_init($this->fcm_url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            
            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($http_code === 200) {
                $result = json_decode($response, true);
                return $result['success'] > 0;
            }
            
            return false;
            
        } catch (Exception $e) {
            error_log("Erro ao enviar notificação push: " . $e->getMessage());
            return false;
        }
    }
    
    // Registrar token do dispositivo
    public function registerDeviceToken($user_id, $device_token, $platform = 'android') {
        require_once 'config/database.php';
        
        try {
            $db = new Database();
            $conn = $db->getConnection();
            
            $query = "INSERT INTO dispositivo_tokens 
                     (usuario_id, token, plataforma, ativo, criado_em) 
                     VALUES (:usuario_id, :token, :plataforma, TRUE, NOW())
                     ON DUPLICATE KEY UPDATE 
                     ativo = TRUE, atualizado_em = NOW()";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':usuario_id', $user_id);
            $stmt->bindParam(':token', $device_token);
            $stmt->bindParam(':plataforma', $platform);
            
            return $stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Erro ao registrar token: " . $e->getMessage());
            return false;
        }
    }
}

// Sistema de notificações unificado
class NotificationManager {
    private $notification_system;
    private $email_notifier;
    private $sms_notifier;
    private $push_notifier;
    
    public function __construct() {
        $this->notification_system = new NotificationSystem();
        $this->email_notifier = new EmailNotifier();
        $this->sms_notifier = new SMSNotifier();
        $this->push_notifier = new PushNotifier();
    }
    
    // Enviar notificação completa
    public function sendCompleteNotification($user_id, $type, $title, $message, $data = null) {
        // Notificação no sistema
        $this->notification_system->send($user_id, $type, $title, $message, $data);
        
        // Obter preferências do usuário
        $preferences = $this->getUserNotificationPreferences($user_id);
        
        // Enviar email se permitido
        if ($preferences['email'] && isset($data['user_email'])) {
            $this->sendEmailNotification($data['user_email'], $type, $title, $message, $data);
        }
        
        // Enviar SMS se permitido
        if ($preferences['sms'] && isset($data['user_phone'])) {
            $this->sendSMSNotification($data['user_phone'], $type, $message);
        }
        
        // Enviar push se permitido
        if ($preferences['push']) {
            $this->sendPushNotification($user_id, $title, $message, $data);
        }
    }
    
    // Enviar notificação de novo pedido completa
    public function sendNewOrderCompleteNotification($order_id, $seller_id, $order_data) {
        // Notificação no sistema
        $this->notification_system->sendNewOrderNotification($order_id, $seller_id);
        
        // Obter dados do vendedor para email
        $seller_info = $this->getUserInfo($seller_id);
        
        if ($seller_info && $seller_info['email']) {
            $email_data = [
                'user_email' => $seller_info['email'],
                'user_name' => $seller_info['nome_completo'],
                'order_number' => $order_data['order_number'],
                'order_total' => $order_data['order_total']
            ];
            
            $this->email_notifier->sendOrderConfirmationEmail(
                $seller_info['email'],
                $seller_info['nome_completo'],
                $email_data
            );
        }
        
        // SMS se tiver telefone
        if ($seller_info && $seller_info['telefone']) {
            $this->sms_notifier->sendOrderConfirmationSMS(
                $seller_info['telefone'],
                $order_data['order_number']
            );
        }
    }
    
    // Obter preferências de notificação do usuário
    private function getUserNotificationPreferences($user_id) {
        require_once 'config/database.php';
        
        try {
            $db = new Database();
            $conn = $db->getConnection();
            
            $query = "SELECT notificacoes_email, notificacoes_sms, notificacoes_push 
                     FROM usuarios WHERE id = :usuario_id";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':usuario_id', $user_id);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return [
                'email' => $result['notificacoes_email'] ?? true,
                'sms' => $result['notificacoes_sms'] ?? true,
                'push' => $result['notificacoes_push'] ?? true
            ];
            
        } catch (PDOException $e) {
            error_log("Erro ao obter preferências: " . $e->getMessage());
            return ['email' => true, 'sms' => true, 'push' => true];
        }
    }
    
    // Obter informações do usuário
    private function getUserInfo($user_id) {
        require_once 'config/database.php';
        
        try {
            $db = new Database();
            $conn = $db->getConnection();
            
            $query = "SELECT nome_completo, email, telefone 
                     FROM usuarios WHERE id = :usuario_id";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':usuario_id', $user_id);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Erro ao obter informações do usuário: " . $e->getMessage());
            return null;
        }
    }
    
    // Enviar email de notificação
    private function sendEmailNotification($email, $type, $title, $message, $data) {
        $email_templates = [
            'order' => 'order_confirmation',
            'order_update' => 'order_update',
            'message' => 'generic',
            'review' => 'generic',
            'stock' => 'generic'
        ];
        
        $template = $email_templates[$type] ?? 'generic';
        
        // Implementar envio de email baseado no template
        // ...
    }
    
    // Enviar SMS de notificação
    private function sendSMSNotification($phone, $type, $message) {
        // Implementar envio de SMS baseado no tipo
        // ...
    }
    
    // Enviar push notification
    private function sendPushNotification($user_id, $title, $body, $data) {
        // Obter tokens do dispositivo
        $tokens = $this->getUserDeviceTokens($user_id);
        
        if (!empty($tokens)) {
            $this->push_notifier->sendPushNotification($tokens, $title, $body, $data);
        }
    }
    
    // Obter tokens do dispositivo do usuário
    private function getUserDeviceTokens($user_id) {
        require_once 'config/database.php';
        
        try {
            $db = new Database();
            $conn = $db->getConnection();
            
            $query = "SELECT token FROM dispositivo_tokens 
                     WHERE usuario_id = :usuario_id AND ativo = TRUE";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':usuario_id', $user_id);
            $stmt->execute();
            
            $tokens = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
            return $tokens;
            
        } catch (PDOException $e) {
            error_log("Erro ao obter tokens: " . $e->getMessage());
            return [];
        }
    }
}

// Inicializar sistema de notificações
$notification_manager = new NotificationManager();
?>