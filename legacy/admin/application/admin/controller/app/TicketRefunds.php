<?php

namespace app\admin\controller\app;

use app\common\controller\Backend;
use think\Exception;

/**
 * 门票退款管理控制器 (TicketRefunds.php)
 * - 继承 Backend 基类
 * - 使用 app 数据库连接
 * - 实现门票退款的增删改查
 * - 退款状态管理
 * - 联动更新门票订单状态
 */
class TicketRefunds extends Backend
{
    
    /**
     * TicketRefunds模型对象
     * @var \app\admin\model\app\TicketRefunds
     */
    protected $model = null;
    
    /**
     * 无需登录的方法,同时也就不需要鉴权了
     * @var array
     */
    protected $noNeedLogin = [];

    /**
     * 无需鉴权的方法,但需要登录
     * @var array
     */
    protected $noNeedRight = ['index', 'add', 'edit', 'del', 'multi'];

    /**
     * 记录错误日志
     */
    private function logError($message, $exception = null) 
    {
        $logFile = ROOT_PATH . 'logs/app_error.log';
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[{$timestamp}] [ERROR] {$message}";
        
        if ($exception) {
            $logMessage .= " - " . $exception->getMessage() . " in " . $exception->getFile() . ":" . $exception->getLine();
        }
        
        $logMessage .= PHP_EOL;
        file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    }

    /**
     * 更新门票订单状态
     * @param string $orderNo 订单编号
     * @param int $refundStatus 退款状态
     */
    private function updateOrderStatus($orderNo, $refundStatus)
    {
        try {
            // 根据退款状态映射订单状态
            $orderStatus = null;
            switch ($refundStatus) {
                case 1: // 退款中
                    $orderStatus = 5; // 订单状态：退款中
                    break;
                case 2: // 已退款
                    $orderStatus = 6; // 订单状态：已退款
                    break;
                default:
                    return; // 其他状态不更新订单
            }
            
            if ($orderStatus !== null) {
                $updateResult = \think\Db::connect('app')
                    ->table('ticket_orders')
                    ->where('order_no', $orderNo)
                    ->update([
                        'status' => $orderStatus,
                        'updated_at' => date('Y-m-d H:i:s')
                    ]);
                
                $this->logError("订单状态更新成功: 订单号={$orderNo}, 新状态={$orderStatus}, 影响行数={$updateResult}");
            }
        } catch (\Exception $e) {
            $this->logError("更新订单状态失败: 订单号={$orderNo}", $e);
        }
    }

    public function _initialize()
    {
        $this->logError("TicketRefunds控制器初始化开始");
        
        // 直接调用父类初始化，不要捕获异常
        parent::_initialize();
        $this->logError("Backend父类初始化完成");
        
        // 确保$auth变量总是可用
        if (!$this->auth) {
            $this->auth = \app\admin\library\Auth::instance();
            $this->logError("创建Auth实例");
        }
        
        // 测试数据库连接
        try {
            // 确保数据库配置正确加载
            $dbConfig = \think\Config::get('database');
            if (!$dbConfig || !isset($dbConfig['app'])) {
                $this->logError("数据库配置未正确加载，尝试手动加载");
                \think\Config::load(APP_PATH . 'database.php', 'database');
                $dbConfig = \think\Config::get('database');
            }
            
            if (isset($dbConfig['app'])) {
                $this->logError("App数据库配置存在，类型: " . ($dbConfig['app']['type'] ?? 'undefined'));
            } else {
                $this->logError("App数据库配置不存在");
            }
            
            $db = \think\Db::connect('app');
            // 简单的连接测试
            $result = $db->query('SELECT 1');
            $this->logError("App数据库连接测试成功");
        } catch (\Exception $e) {
            $this->logError("App数据库连接失败", $e);
        }
        
        try {
            $this->model = new \app\admin\model\app\TicketRefunds;
            $this->logError("TicketRefunds模型创建成功");
            
            // 测试模型连接
            $count = $this->model->count();
            $this->logError("模型查询测试成功，门票退款总数: " . $count);
        } catch (\Exception $e) {
            $this->logError("TicketRefunds模型创建或查询失败", $e);
            // 创建一个临时查询构造器用于测试
            try {
                $this->model = \think\Db::connect('app')->name('ticket_refunds');
                $this->logError("使用临时查询构造器替代");
            } catch (\Exception $e2) {
                $this->logError("临时查询构造器也失败", $e2);
            }
        }
        
        try {
            $statusList = ['0' => '申请中', '1' => '退款中', '2' => '已退款', '3' => '退款失败'];
            $this->logError("状态列表设置成功: " . json_encode($statusList));
            
            // 确保权限对象可用 - FastAdmin需要
            $this->view->assign("auth", $this->auth);
            $this->view->assign("statusList", $statusList);
            $this->logError("视图变量赋值完成");
        } catch (\Exception $e) {
            $this->logError("视图变量赋值失败", $e);
        }
        
        $this->logError("TicketRefunds控制器初始化完全完成");
    }
    
    /**
     * 默认生成的控制器所继承的父类中有index/add/edit/del/multi五个基础方法、destroy/restore/recyclebin三个回收站方法
     * 因此在当前控制器中可不用编写增删改查的代码,除非需要自定义
     * 如果需要自定义，请复制对应的方法至此文件中
     */

    /**
     * 查看
     */
    public function index()
    {
        $this->logError("index方法被调用");
        
        //设置过滤方法
        $this->request->filter(['strip_tags', 'trim']);
        
        $this->logError("请求类型: " . ($this->request->isAjax() ? 'AJAX' : 'HTML'));
        $this->logError("请求参数: " . json_encode($this->request->param()));
        
        if ($this->request->isAjax()) {
            $this->logError("处理AJAX请求");
            
            //如果发送的来源是Selectpage，则转发到Selectpage
            if ($this->request->request('keyField')) {
                $this->logError("转发到Selectpage");
                return $this->selectpage();
            }
            
            try {
                $this->logError("开始构建查询参数");
                list($where, $sort, $order, $offset, $limit) = $this->buildparams();
                $this->logError("查询参数构建完成: where=" . json_encode($where) . ", sort=$sort, order=$order, offset=$offset, limit=$limit");
                
                $this->logError("开始执行模型查询");
                $list = $this->model
                    ->where($where)
                    ->order($sort, $order)
                    ->paginate($limit);
                
                $this->logError("模型查询完成，总数: " . $list->total() . ", 当前页数据量: " . count($list->items()));
                
                $result = array("total" => $list->total(), "rows" => $list->items());
                
                $this->logError("准备返回JSON数据");
                return json($result);
                
            } catch (\Exception $e) {
                $this->logError("AJAX查询失败", $e);
                return json(["total" => 0, "rows" => [], "error" => $e->getMessage()]);
            }
        }
        
        $this->logError("返回HTML视图");
        
        // 调试信息：检查视图配置
        $config = $this->view->config;
        $this->logError("视图配置: " . json_encode($config));
        
        // 检查布局模板是否设置
        $this->logError("当前布局: " . ($this->layout ?? 'null'));
        
        return $this->view->fetch();
    }

    /**
     * 添加
     */
    public function add()
    {
        if ($this->request->isPost()) {
            $params = $this->request->post("row/a");
            if ($params) {
                $params = $this->preExcludeFields($params);
                
                // 手动设置时间戳为timestamp格式
                $now = date('Y-m-d H:i:s');
                $params['created_at'] = $now;
                $params['updated_at'] = $now;
                
                // 如果是已退款状态，自动设置退款时间
                if (isset($params['status']) && $params['status'] == 2) {
                    $params['refund_time'] = $now;
                }
                
                $result = false;
                \think\Db::startTrans();
                try {
                    //是否采用模型验证
                    if ($this->modelValidate) {
                        $name = str_replace("\\model\\", "\\validate\\", get_class($this->model));
                        $validate = is_bool($this->modelValidate) ? ($this->modelSceneValidate ? $name . '.add' : $name) : $this->modelValidate;
                        $this->model->validateFailException(true)->validate($validate);
                    }
                    $result = $this->model->allowField(true)->save($params);
                    
                    // 如果退款状态是退款中或已退款，同步更新订单状态
                    if (isset($params['status']) && in_array($params['status'], [1, 2]) && isset($params['order_no'])) {
                        $this->updateOrderStatus($params['order_no'], $params['status']);
                    }
                    
                    \think\Db::commit();
                } catch (\think\exception\PDOException $e) {
                    \think\Db::rollback();
                    $this->error($e->getMessage());
                } catch (\think\Exception $e) {
                    \think\Db::rollback();
                    $this->error($e->getMessage());
                }
                if ($result !== false) {
                    $this->success();
                } else {
                    $this->error(__('No rows were inserted'));
                }
            }
            $this->error(__('Parameter %s can not be empty', ''));
        }
        
        // 传递状态列表到视图
        $statusList = ['0' => '申请中', '1' => '退款中', '2' => '已退款', '3' => '退款失败'];
        $this->view->assign("statusList", $statusList);
        
        return $this->view->fetch();
    }

    /**
     * 编辑
     */
    public function edit($ids = null)
    {
        $this->logError("编辑门票退款ID: " . $ids);
        
        // 使用原生查询获取完整数据，避免hidden字段影响
        $row = \think\Db::connect('app')->table('ticket_refunds')->where('id', $ids)->find();
        $this->logError("获取到的门票退款数据: " . json_encode($row));
        
        if (!$row) {
            $this->error(__('No Results were found'));
        }
        
        $adminIds = $this->getDataLimitAdminIds();
        if (is_array($adminIds)) {
            if (!in_array($row[$this->dataLimitField], $adminIds)) {
                $this->error(__('You have no permission'));
            }
        }
        
        if ($this->request->isPost()) {
            $params = $this->request->post("row/a");
            $this->logError("提交的编辑数据: " . json_encode($params));
            
            if ($params) {
                $params = $this->preExcludeFields($params);
                
                // 手动设置更新时间
                $params['updated_at'] = date('Y-m-d H:i:s');
                
                // 状态变化逻辑处理
                $oldStatus = $row['status'];
                $newStatus = isset($params['status']) ? $params['status'] : $oldStatus;
                
                // 如果状态变为已退款且之前没有退款时间，自动设置退款时间
                if ($newStatus == 2 && empty($row['refund_time'])) {
                    $params['refund_time'] = date('Y-m-d H:i:s');
                }
                
                $result = false;
                \think\Db::startTrans();
                try {
                    // 直接使用数据库更新，避免模型验证问题
                    $result = \think\Db::connect('app')->table('ticket_refunds')->where('id', $ids)->update($params);
                    $this->logError("数据库更新结果: " . $result);
                    
                    // 如果退款状态发生变化，且新状态是退款中或已退款，同步更新订单状态
                    if ($oldStatus != $newStatus && in_array($newStatus, [1, 2])) {
                        $this->updateOrderStatus($row['order_no'], $newStatus);
                    }
                    
                    \think\Db::commit();
                } catch (\think\exception\PDOException $e) {
                    \think\Db::rollback();
                    $this->logError("数据库错误: " . $e->getMessage());
                    $this->error($e->getMessage());
                } catch (\think\Exception $e) {
                    \think\Db::rollback();
                    $this->logError("系统错误: " . $e->getMessage());
                    $this->error($e->getMessage());
                }
                
                if ($result !== false) {
                    $this->logError("编辑成功，即将调用success()");
                    $this->logError("success()调用前的最后一行日志");
                    $this->success("编辑成功"); // 添加成功消息
                } else {
                    $this->logError("没有更新任何记录，result=" . var_export($result, true));
                    $this->error(__('No rows were updated'));
                }
            } else {
                $this->error(__('Parameter %s can not be empty', ''));
            }
        }
        
        // 传递状态列表到视图
        $statusList = ['0' => '申请中', '1' => '退款中', '2' => '已退款', '3' => '退款失败'];
        $this->view->assign("statusList", $statusList);
        $this->view->assign("row", $row);
        
        // 详细记录传递给视图的数据
        $this->logError("传递给视图的row数据: " . json_encode($row));
        $this->logError("row中order_no字段: " . ($row['order_no'] ?? 'null'));
        $this->logError("row中refund_no字段: " . ($row['refund_no'] ?? 'null'));
        $this->logError("statusList: " . json_encode($statusList));
        
        $this->logError("视图数据已设置，开始渲染");
        return $this->view->fetch();
    }

    /**
     * 删除
     */
    public function del($ids = "")
    {
        if (!$this->request->isPost()) {
            $this->error(__("Invalid parameters"));
        }
        $ids = $ids ? $ids : $this->request->post("ids");
        if ($ids) {
            $pk = $this->model->getPk();
            $adminIds = $this->getDataLimitAdminIds();
            if (is_array($adminIds)) {
                $this->model->where($this->dataLimitField, 'in', $adminIds);
            }
            $list = $this->model->where($pk, 'in', $ids)->select();

            $count = 0;
            \think\Db::startTrans();
            try {
                foreach ($list as $k => $v) {
                    $count += $v->delete();
                }
                \think\Db::commit();
            } catch (\think\exception\PDOException $e) {
                \think\Db::rollback();
                $this->error($e->getMessage());
            } catch (\think\Exception $e) {
                \think\Db::rollback();
                $this->error($e->getMessage());
            }
            if ($count) {
                $this->success();
            } else {
                $this->error(__('No rows were deleted'));
            }
        }
        $this->error(__('Parameter %s can not be empty', 'ids'));
    }
}