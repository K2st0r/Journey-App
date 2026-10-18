<?php

namespace app\admin\controller\app;

use app\common\controller\Backend;
use think\Exception;

/**
 * 用户管理控制器 (Users.php)
 * - 继承 Backend 基类
 * - 使用 app 数据库连接
 * - 实现用户的增删改查
 * - 用户状态管理
 * - 密码重置功能
 */
class Users extends Backend
{
    
    /**
     * Users模型对象
     * @var \app\admin\model\app\Users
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

    public function _initialize()
    {
        $this->logError("Users控制器初始化开始");
        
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
            $this->model = new \app\admin\model\app\Users;
            $this->logError("Users模型创建成功");
            
            // 测试模型连接
            $count = $this->model->count();
            $this->logError("模型查询测试成功，用户总数: " . $count);
        } catch (\Exception $e) {
            $this->logError("Users模型创建或查询失败", $e);
            // 创建一个临时查询构造器用于测试
            try {
                $this->model = \think\Db::connect('app')->name('users');
                $this->logError("使用临时查询构造器替代");
            } catch (\Exception $e2) {
                $this->logError("临时查询构造器也失败", $e2);
            }
        }
        
        try {
            $statusList = ['0' => '禁用', '1' => '启用'];
            $this->logError("状态列表设置成功: " . json_encode($statusList));
            
            // 确保权限对象可用 - FastAdmin需要
            $this->view->assign("auth", $this->auth);
            $this->view->assign("statusList", $statusList);
            $this->logError("视图变量赋值完成");
        } catch (\Exception $e) {
            $this->logError("视图变量赋值失败", $e);
        }
        
        $this->logError("Users控制器初始化完全完成");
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
                
                if (isset($params['password'])) {
                    $params['password'] = password_hash($params['password'], PASSWORD_DEFAULT);
                    $this->logError("密码已使用bcrypt加密");
                }
                
                // 手动设置时间戳为datetime格式
                $now = date('Y-m-d H:i:s');
                $params['create_time'] = $now;
                $params['update_time'] = $now;
                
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
        $statusList = ['0' => '禁用', '1' => '启用'];
        $this->view->assign("statusList", $statusList);
        
        return $this->view->fetch();
    }

    /**
     * 编辑
     */
    public function edit($ids = null)
    {
        $this->logError("编辑用户ID: " . $ids);
        
        // 使用原生查询获取完整数据，避免hidden字段影响
        $row = \think\Db::connect('app')->table('users')->where('id', $ids)->find();
        $this->logError("获取到的用户数据: " . json_encode($row));
        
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
                
                // 如果密码为空，则不更新密码
                if (isset($params['password']) && $params['password'] === '') {
                    unset($params['password']);
                    $this->logError("密码为空，不更新密码字段");
                } elseif (isset($params['password'])) {
                    $params['password'] = password_hash($params['password'], PASSWORD_DEFAULT);
                    $this->logError("密码已使用bcrypt加密");
                }
                
                // 手动设置更新时间
                $params['update_time'] = date('Y-m-d H:i:s');
                
                $result = false;
                \think\Db::startTrans();
                try {
                    // 直接使用数据库更新，避免模型验证问题
                    $result = \think\Db::connect('app')->table('users')->where('id', $ids)->update($params);
                    $this->logError("数据库更新结果: " . $result);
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
        $statusList = ['0' => '禁用', '1' => '启用'];
        $this->view->assign("statusList", $statusList);
        $this->view->assign("row", $row);
        
        // 详细记录传递给视图的数据
        $this->logError("传递给视图的row数据: " . json_encode($row));
        $this->logError("row中phone字段: " . ($row['phone'] ?? 'null'));
        $this->logError("row中username字段: " . ($row['username'] ?? 'null'));
        $this->logError("statusList: " . json_encode($statusList));
        
        $this->logError("视图数据已设置，开始渲染");
        return $this->view->fetch();
    }

    /**
     * 验证密码（兼容MD5和bcrypt）
     * @param string $inputPassword 输入的明文密码
     * @param string $storedPassword 数据库中存储的密码hash
     * @return bool 验证是否成功
     */
    public static function verifyPassword($inputPassword, $storedPassword)
    {
        // 检查是否是bcrypt格式的密码（以$2开头）
        if (substr($storedPassword, 0, 2) === '$2') {
            // 使用bcrypt验证
            return password_verify($inputPassword, $storedPassword);
        } else {
            // 兼容旧的MD5密码
            return md5($inputPassword) === $storedPassword;
        }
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