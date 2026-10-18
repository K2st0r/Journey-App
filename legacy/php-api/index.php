<?php
/**
 * API入口文件
 * 处理所有API请求并路由到对应的处理文件
 */

// 引入配置文件
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

// 引入工具函数
require_once __DIR__ . '/utils/auth.php';

// 调试信息
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 记录请求信息到日志
$logFile = __DIR__ . '/debug.log';
file_put_contents($logFile, date('[Y-m-d H:i:s] ') . "请求URI: " . $_SERVER['REQUEST_URI'] . "\n", FILE_APPEND);
file_put_contents($logFile, date('[Y-m-d H:i:s] ') . "请求方法: " . $_SERVER['REQUEST_METHOD'] . "\n", FILE_APPEND);
file_put_contents($logFile, date('[Y-m-d H:i:s] ') . "POST数据: " . file_get_contents('php://input') . "\n\n", FILE_APPEND);

// 记录所有的请求信息到日志
$requestData = [
    'uri' => $_SERVER['REQUEST_URI'],
    'method' => $_SERVER['REQUEST_METHOD'],
    'get' => $_GET,
    'post' => $_POST,
    'body' => file_get_contents('php://input'),
    'headers' => getallheaders()
];
logMessage('DEBUG', '接收到原始请求', $requestData);

// 获取请求路径
$requestUri = $_SERVER['REQUEST_URI'];

// 分离查询字符串
$uriParts = explode('?', $requestUri);
$baseRequestUri = $uriParts[0]; // 使用没有查询字符串的路径

// 支持多种路径格式
// 1. /api/user/register (标准格式)
// 2. /user/register (无api前缀)
if (strpos($baseRequestUri, '/api/') === 0) {
    // 标准格式：/api/module/action
    $basePath = '/api';
} else {
    // 可能是直接 /module/action 格式
    $basePath = '';
}

// 解析请求路径 - 使用没有查询字符串的路径
$pathInfo = substr($baseRequestUri, strpos($baseRequestUri, $basePath) + strlen($basePath));
$pathSegments = array_values(array_filter(explode('/', $pathInfo)));

// 默认模块和操作
$module = isset($pathSegments[0]) ? $pathSegments[0] : 'index';
$action = isset($pathSegments[1]) ? $pathSegments[1] : 'index';
$id = isset($pathSegments[2]) ? $pathSegments[2] : null;

// 记录更详细的请求处理信息
logMessage('DEBUG', '请求路径处理', [
    'originalUri' => $requestUri,
    'baseRequestUri' => $baseRequestUri,
    'uriParts' => $uriParts,
    'basePath' => $basePath,
    'pathInfo' => $pathInfo,
    'pathSegments' => $pathSegments,
    'module' => $module,
    'action' => $action,
    'id' => $id,
    'get' => $_GET,
    'post' => $_POST
]);

// 记录请求日志
logMessage('INFO', 'API请求解析', [
    'uri' => $requestUri,
    'basePath' => $basePath,
    'pathInfo' => $pathInfo,
    'module' => $module,
    'action' => $action,
    'id' => $id,
    'pathSegments' => $pathSegments,
    'method' => $_SERVER['REQUEST_METHOD']
]);

// 处理CORS预检请求
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept, Authorization');
    header('Access-Control-Max-Age: 86400');  // 24小时
    exit(0);
}

// 添加CORS头部到所有响应
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept, Authorization');

// 用户模块路由
if ($module === 'user') {
    switch ($action) {
        case 'login':
            require_once __DIR__ . '/user/login.php';
            break;
            
        case 'register':
            require_once __DIR__ . '/user/register.php';
            break;
            
        case 'guest-login':
            require_once __DIR__ . '/user/guest-login.php';
            break;
            
        case 'info':
            require_once __DIR__ . '/user/info.php';
            break;
            
        case 'update':
            require_once __DIR__ . '/user/update.php';
            break;
            
        case 'password':
            require_once __DIR__ . '/user/password.php';
            break;
            
        case 'logout':
            require_once __DIR__ . '/user/logout.php';
            break;
            
        case 'upload-avatar':
            require_once __DIR__ . '/user/upload-avatar.php';
            break;
            
        case 'upload-post-image':
            require_once __DIR__ . '/user/upload-post-image.php';
            break;
            
        default:
            jsonResponse(404, '请求的API不存在: ' . $action);
    }
}
// 管理模块路由
else if ($module === 'manage') {
    logMessage('DEBUG', '进入管理模块路由', [
        'action' => $action,
        'actionLength' => strlen($action),
        'actionHex' => bin2hex($action),
        'pathSegments' => $pathSegments,
        'actionEqualsUsers' => ($action === 'users'),
        'actionEqualsProducts' => ($action === 'products'),
        'actionEqualsCategories' => ($action === 'categories'),
        'actionEqualsCart' => ($action === 'cart'),
        'actionEqualsAddress' => ($action === 'address'),
        'actionTrimmed' => trim($action),
        'actionTrimmedEquals' => (trim($action) === 'address')
    ]);
    
    // 检查是否为用户管理
    if ($action === 'users') {
        // 检查是否为特定用户操作
        if (isset($pathSegments[2]) && is_numeric($pathSegments[2])) {
            // 检查是否为头像上传
            if (isset($pathSegments[3]) && $pathSegments[3] === 'avatar') {
                require_once __DIR__ . '/manage/user_avatar.php';
            } else {
                // 用户详情更新
                require_once __DIR__ . '/manage/users.php';
            }
        } else {
            // 用户列表操作
            jsonResponse(501, '用户列表API尚未实现');
        }
    } 
    // 商品管理API
    else if ($action === 'products') {
        require_once __DIR__ . '/manage/product.php';
    }
    // 商品分类管理API
    else if ($action === 'categories') {
        require_once __DIR__ . '/manage/category.php';
    }
    // 购物车管理API
    else if ($action === 'cart') {
        require_once __DIR__ . '/manage/cart.php';
    }
    // 论坛点赞管理API
    else if ($action === 'forum_like') {
        logMessage('DEBUG', '匹配到论坛点赞管理API路由', [
            'action' => $action,
            'pathSegments' => $pathSegments,
            'method' => $_SERVER['REQUEST_METHOD']
        ]);
        require_once __DIR__ . '/manage/forum_like.php';
    }
    // 论坛回复管理API
    else if ($action === 'forum_replies') {
        logMessage('DEBUG', '匹配到论坛回复管理API路由', [
            'action' => $action,
            'pathSegments' => $pathSegments,
            'method' => $_SERVER['REQUEST_METHOD']
        ]);
        require_once __DIR__ . '/manage/forum_replies.php';
    }
    // 地址管理API
    else if ($action === 'address' || trim($action) === 'address' || strpos($action, 'address') !== false) {
        logMessage('DEBUG', '匹配到地址管理API路由', [
            'action' => $action,
            'pathSegments' => $pathSegments
        ]);
        require_once __DIR__ . '/manage/address.php';
    }
    // 订单管理API
    else if ($action === 'orders' || $action === 'order') {
        logMessage('DEBUG', '匹配到订单管理API路由', [
            'action' => $action,
            'pathSegments' => $pathSegments
        ]);
        require_once __DIR__ . '/manage/order.php';
    }
    // 门票订单管理API
    else if ($action === 'ticket_orders' || $action === 'ticket_order') {
        logMessage('DEBUG', '匹配到门票订单管理API路由', [
            'action' => $action,
            'pathSegments' => $pathSegments
        ]);
        require_once __DIR__ . '/manage/ticket_order.php';
    }
    // 活动报名管理API
    else if ($action === 'activity_registrations' || $action === 'activity_registration') {
        logMessage('DEBUG', '匹配到活动报名管理API路由', [
            'action' => $action,
            'pathSegments' => $pathSegments
        ]);
        require_once __DIR__ . '/manage/activity_registrations.php';
    }
    // 收藏管理API
    else if ($action === 'favorites') {
        logMessage('DEBUG', '匹配到收藏管理API路由', [
            'action' => $action,
            'pathSegments' => $pathSegments
        ]);
        require_once __DIR__ . '/manage/favorites.php';
    }
    // 建筑管理API
    else if ($action === 'buildings' || $action === 'building') {
        logMessage('DEBUG', '匹配到建筑管理API路由', [
            'action' => $action,
            'pathSegments' => $pathSegments
        ]);
        
        // 检查是否是子景点相关请求
        if (isset($pathSegments[2]) && $pathSegments[2] === 'sub-spots') {
            logMessage('DEBUG', '匹配到子景点API路由', [
                'pathSegments' => $pathSegments
            ]);
            
            // 检查是否是子景点详情请求
            if (isset($pathSegments[3]) && $pathSegments[3] === 'detail') {
                $_GET['detail'] = true;
            }
            
            require_once __DIR__ . '/manage/building-sub-spots.php';
        }
        // 检查是否是请求分类列表
        else if (isset($pathSegments[2]) && $pathSegments[2] === 'categories') {
            // 标记为分类请求，在buildings.php中处理
            $_GET['category_request'] = true;
            require_once __DIR__ . '/manage/buildings.php';
        }
        else {
            require_once __DIR__ . '/manage/buildings.php';
        }
    }
    // 文物管理API
    else if ($action === 'heritage') {
        logMessage('DEBUG', '匹配到文物管理API路由', [
            'action' => $action,
            'pathSegments' => $pathSegments
        ]);
        
        // 检查是否是请求分类列表
        if (isset($pathSegments[2]) && $pathSegments[2] === 'categories') {
            // 标记为分类请求，在heritage.php中处理
            $_GET['category_request'] = true;
        }
        
        require_once __DIR__ . '/manage/heritage.php';
    }
    // 门票管理API
    else if ($action === 'tickets' || $action === 'ticket') {
        logMessage('DEBUG', '匹配到门票管理API路由', [
            'action' => $action,
            'pathSegments' => $pathSegments
        ]);
        
        // 检查是否是请求分类列表
        if (isset($pathSegments[2]) && $pathSegments[2] === 'categories') {
            // 标记为分类请求，在tickets.php中处理
            $_GET['category_request'] = true;
        }
        
        require_once __DIR__ . '/manage/tickets.php';
    }
    // 文化活动管理API
    else if ($action === 'activities' || $action === 'activity') {
        logMessage('DEBUG', '匹配到文化活动管理API路由', [
            'action' => $action,
            'pathSegments' => $pathSegments
        ]);
        
        // 检查是否是请求活动类型列表
        if (isset($pathSegments[2]) && $pathSegments[2] === 'types') {
            // 标记为类型请求，在activities.php中处理
            $_GET['type_request'] = true;
        }
        
        require_once __DIR__ . '/manage/activities.php';
    }
    // 用户主页管理API
    else if ($action === 'user_profile') {
        logMessage('DEBUG', '匹配到用户主页管理API路由', [
            'action' => $action,
            'pathSegments' => $pathSegments,
            'method' => $_SERVER['REQUEST_METHOD']
        ]);
        require_once __DIR__ . '/manage/user_profile.php';
    }
    // 密码重置管理API
    else if ($action === 'reset_password') {
        logMessage('DEBUG', '匹配到密码重置管理API路由', [
            'action' => $action,
            'pathSegments' => $pathSegments,
            'method' => $_SERVER['REQUEST_METHOD']
        ]);
        require_once __DIR__ . '/manage/reset_password.php';
    }
    // AR体验管理API
    else if ($action === 'ar_experiences' || $action === 'ar_experience') {
        logMessage('DEBUG', '匹配到AR体验管理API路由', [
            'action' => $action,
            'pathSegments' => $pathSegments,
            'method' => $_SERVER['REQUEST_METHOD']
        ]);
        
        // 检查是否是请求分类列表
        if (isset($pathSegments[2]) && $pathSegments[2] === 'categories') {
            // 标记为分类请求，在ar_experiences.php中处理
            $_GET['category_request'] = true;
        }
        
        require_once __DIR__ . '/manage/ar_experiences.php';
    }
    else {
        jsonResponse(404, '请求的管理API不存在: ' . $action);
    }
}
// 地址模块路由（直接访问）
else if ($module === 'address') {
    require_once __DIR__ . '/manage/address.php';
}
// 建筑模块路由（直接访问）
else if ($module === 'buildings' || $module === 'building') {
    require_once __DIR__ . '/manage/buildings.php';
}
// 门票订单模块路由（直接访问）
else if ($module === 'ticket_order' || $module === 'ticket_orders') {
    require_once __DIR__ . '/manage/ticket_order.php';
}
// 论坛模块路由
else if ($module === 'forum') {
    logMessage('DEBUG', '匹配到论坛模块路由', [
        'action' => $action,
        'pathSegments' => $pathSegments
    ]);
    
    // 检查是否是请求分类列表
    if ($action === 'categories') {
        // 标记为分类请求，在forum.php中处理
        $_GET['category_request'] = true;
        require_once __DIR__ . '/manage/forum.php';
    }
    // 论坛点赞相关
    else if ($action === 'like') {
        require_once __DIR__ . '/manage/forum_like.php';
    }
    // 论坛取消点赞
    else if ($action === 'unlike') {
        $_GET['unlike'] = true;
        require_once __DIR__ . '/manage/forum_like.php';
    }
    // 论坛回复相关
    else if ($action === 'replies') {
        require_once __DIR__ . '/manage/forum_replies.php';
    }
    // 用户发表的帖子
    else if ($action === 'my_posts') {
        require_once __DIR__ . '/manage/forum_my_posts.php';
    }
    else {
        require_once __DIR__ . '/manage/forum.php';
    }
}
// 商城模块路由
else if ($module === 'mall') {
    // 商城相关API路由
    jsonResponse(501, '商城API尚未实现');
}
// 景点模块
else if ($module === 'spots') {
    // 景点相关API路由
    jsonResponse(501, '景点API尚未实现');
}
// 分享页面模块
else if ($module === 'share' || $module === 'share.php') {
    // 分享页面路由
    logMessage('DEBUG', '访问分享页面', [
        'module' => $module,
        'pathSegments' => $pathSegments,
        'get' => $_GET
    ]);
    
    // 如果是share.php的访问，需要处理
    require_once __DIR__ . '/share.php';
}
// 默认模块
else if ($module === 'index') {
    // 显示API默认页面
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html>
    <html>
    <head>
        <title>晋韵古建API服务</title>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <style>
            body { 
                font-family: Arial, sans-serif; 
                margin: 0;
                padding: 20px;
                line-height: 1.6;
            }
            h1 { color: #333; }
            .container { 
                max-width: 800px;
                margin: 0 auto;
                padding: 20px;
                background: #f9f9f9;
                border-radius: 5px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            }
            .endpoint {
                background: #fff;
                padding: 15px;
                margin-bottom: 10px;
                border-radius: 5px;
                border-left: 4px solid #2196F3;
            }
            .method {
                font-weight: bold;
                margin-right: 10px;
            }
            .method.get { color: #2196F3; }
            .method.post { color: #4CAF50; }
            .method.put { color: #FF9800; }
            .method.delete { color: #f44336; }
        </style>
    </head>
    <body>
        <div class="container">
            <h1>晋韵古建API服务</h1>
            <p>API服务已成功启动，可以使用以下端点访问服务：</p>
            
            <h2>用户相关</h2>
            <div class="endpoint">
                <span class="method post">POST</span> /api/user/login - 用户登录
            </div>
            <div class="endpoint">
                <span class="method post">POST</span> /api/user/register - 用户注册
            </div>
            <div class="endpoint">
                <span class="method post">POST</span> /api/user/guest-login - 游客登录（自动创建游客账号）
            </div>
            <div class="endpoint">
                <span class="method get">GET</span> /api/user/info - 获取用户信息
            </div>
            <div class="endpoint">
                <span class="method put">PUT</span> /api/user/update - 更新用户信息
            </div>
            <div class="endpoint">
                <span class="method put">PUT</span> /api/user/password - 修改密码
            </div>
            <div class="endpoint">
                <span class="method post">POST</span> /api/user/logout - 退出登录
            </div>
            
            <h2>建筑/景点相关</h2>
            <div class="endpoint">
                <span class="method get">GET</span> /api/manage/buildings - 获取建筑/景点列表
            </div>
            <div class="endpoint">
                <span class="method get">GET</span> /api/manage/buildings?id=1 - 获取建筑/景点详情
            </div>
            <div class="endpoint">
                <span class="method post">POST</span> /api/manage/buildings - 添加建筑/景点
            </div>
            <div class="endpoint">
                <span class="method put">PUT</span> /api/manage/buildings - 更新建筑/景点
            </div>
            <div class="endpoint">
                <span class="method delete">DELETE</span> /api/manage/buildings?id=1 - 删除建筑/景点
            </div>
            
            <h2>论坛相关</h2>
            <div class="endpoint">
                <span class="method get">GET</span> /api/forum/posts - 获取论坛帖子列表
            </div>
            
            <h2>AR体验相关</h2>
            <div class="endpoint">
                <span class="method get">GET</span> /api/manage/ar_experiences - 获取AR体验列表
            </div>
            <div class="endpoint">
                <span class="method get">GET</span> /api/manage/ar_experiences?id=1 - 获取AR体验详情
            </div>
            <div class="endpoint">
                <span class="method get">GET</span> /api/manage/ar_experiences/categories - 获取AR体验分类
            </div>
            <div class="endpoint">
                <span class="method get">GET</span> /api/manage/ar_experiences/stats - 获取AR体验统计
            </div>
            <div class="endpoint">
                <span class="method post">POST</span> /api/manage/ar_experiences - 添加AR体验
            </div>
            <div class="endpoint">
                <span class="method put">PUT</span> /api/manage/ar_experiences - 更新AR体验
            </div>
            <div class="endpoint">
                <span class="method delete">DELETE</span> /api/manage/ar_experiences?id=1 - 删除AR体验
            </div>
            
            <h2>商城相关</h2>
            <div class="endpoint">
                <span class="method get">GET</span> /api/mall/products - 获取商品列表
            </div>
            
            <p>API版本：' . APP_VERSION . '</p>
            <p>服务时间：' . date('Y-m-d H:i:s') . '</p>
        </div>
    </body>
    </html>';
    exit;
}
// 直接访问的路由
else if ($module === 'tickets') {
    require_once __DIR__ . '/manage/tickets.php';
}
// 文化活动模块路由（直接访问）
else if ($module === 'activities' || $module === 'activity') {
    require_once __DIR__ . '/manage/activities.php';
}
// 活动报名模块路由（直接访问）
else if ($module === 'activity_registrations' || $module === 'activity_registration') {
    require_once __DIR__ . '/manage/activity_registrations.php';
}
else {
    // 未找到对应的模块
    jsonResponse(404, '请求的API不存在: ' . $module);
}

// 如果执行到这里，表示代码未正确结束
jsonResponse(500, '服务器内部错误'); 

// 先检查文件内容，然后添加点赞路由 