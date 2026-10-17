<template>
  <view class="ar-container">
    <!-- 顶部导航栏 -->
    <view class="nav-bar" :style="{ paddingTop: statusBarHeight + 'px' }">
      <view class="back-btn" @tap="goBack">
        <uni-icons type="left" size="22" color="#FFFFFF"></uni-icons>
      </view>
      <text class="title">{{ title }}</text>
    </view>
    
    <!-- 微信小程序容器 -->
    <!-- #ifdef MP-WEIXIN -->
    <view class="miniprogram-container" v-if="!isWebView">
      <button class="ar-button" @tap="openMiniProgram">打开AR体验</button>
    </view>
    <!-- #endif -->
    
    <!-- Web容器 -->
    <web-view 
      v-if="isWebView"
      :src="url" 
      @message="handleMessage" 
      @error="handleError"
      :webview-styles="{
        progress: {
          color: '#1E88E5'
        }
      }"
      :fullscreen="true"
    ></web-view>
    
    <!-- 错误状态显示 -->
    <view class="error-container" v-if="hasError">
      <view class="error-content">
        <uni-icons type="info-filled" size="60" color="#FF6B6B"></uni-icons>
        <text class="error-title">{{ errorTitle }}</text>
        <text class="error-message">{{ errorMessage }}</text>
        <view class="error-actions">
          <button class="retry-btn" @tap="handleRetry" v-if="canRetry">重新加载</button>
          <button class="back-btn-error" @tap="goBack">返回上页</button>
        </view>
      </view>
    </view>
  </view>
</template>

<script>
export default {
  data() {
    return {
      statusBarHeight: 0,
      url: '',
      title: 'AR体验',
      isWebView: false,
      isOfficialAccount: false,
      userId: '',
      appId: 'wx123456789', // 替换为实际的小程序 appId
      miniprogramPath: '',
      arConfig: {
        kivicubeAppId: 'wx123456789', // Kivicube 小程序的 appId
        scenes: {
          illustration: '2UkKrw459l6POT12d5PS897761kn7oz7',
          dragonBoat: 'fK75Ay45219974ZV8iFlh92vD8kxN20S'
        }
      },
      exitPath: '/pages/AR/AR', // 退出时的返回路径
      isFromMiniProgram: false,
      hasError: false,
      errorTitle: '',
      errorMessage: '',
      canRetry: false,
      currentScene: '' // 添加当前场景ID
    };
  },
  onLoad(options) {
    this.statusBarHeight = uni.getSystemInfoSync().statusBarHeight;
    
    // 获取传递的参数
    if (options.url) {
      try {
        this.url = decodeURIComponent(options.url);
        
        // 检查URL是否为空或无效
        if (!this.isValidUrl(this.url)) {
          this.showError('链接无效', '云端数据表中的链接字段为空或格式不正确，请联系管理员检查数据配置', false);
          return;
        }
        
        // 判断是否为 Kivicube AR 场景
        console.log('检查URL是否为Kivicube场景:', this.url);
        if (this.url.includes('kivicube.com/scenes/')) {
          const sceneId = this.url.split('/').pop();
          console.log('解析到场景ID:', sceneId);
          if (sceneId) {
            this.handleKivicubeScene(sceneId);
          } else {
            console.warn('无法解析场景ID，使用webview加载');
            // 如果无法解析场景ID，仍然尝试作为普通webview加载
            this.isWebView = true;
          }
        } else {
          console.log('非Kivicube场景，使用webview加载');
          this.isWebView = true;
        }
      } catch (error) {
        console.warn('URL解码失败，尝试使用原始URL:', error);
        // 如果解码失败，尝试使用原始URL
        this.url = options.url;
        
        // 再次检查URL有效性
        if (!this.isValidUrl(this.url)) {
          this.showError('链接无效', '云端数据表中的链接字段为空或格式不正确，请联系管理员检查数据配置', false);
          return;
        }
        
        this.isWebView = true;
      }
    } else {
      // 如果没有URL参数，显示错误
      this.showError('参数错误', '缺少必要的URL参数，请检查链接是否正确', false);
      return;
    }
    
    if (options.title) {
      try {
        this.title = decodeURIComponent(options.title);
      } catch (error) {
        this.title = 'AR体验'; // 使用默认标题
      }
    }
    
    // #ifdef MP-WEIXIN
    // 保存当前页面路径到缓存
    uni.setStorageSync('lastPage', 'ARWebview');
    // #endif
  },
  onShow() {
    // #ifdef MP-WEIXIN
    if (this.isFromMiniProgram) {
      console.log('从小程序返回');
      this.handleReturn();
    }
    // #endif
  },
  methods: {
    goBack() {
      // #ifdef MP-WEIXIN
      if (this.isWebView) {
        uni.navigateBack();
      } else {
        this.handleReturn();
      }
      // #endif
      
      // #ifndef MP-WEIXIN
      uni.navigateBack();
      // #endif
    },
    
    // 处理返回逻辑
    handleReturn() {
      const pages = getCurrentPages();
      
      // #ifdef MP-WEIXIN
      // 检查页面栈
      if (pages.length > 1) {
        // 有上一页，使用 navigateBack
        uni.navigateBack({
          delta: 1,
          success: () => {
            // 清除缓存
            uni.removeStorageSync('lastPage');
          }
        });
      } else {
        // 没有上一页，重定向到 AR 页面
        uni.reLaunch({
          url: this.exitPath,
          success: () => {
            // 清除缓存
            uni.removeStorageSync('lastPage');
          }
        });
      }
      // #endif
    },
    
    // 处理 Kivicube AR 场景
    handleKivicubeScene(sceneId) {
      // 设置当前场景ID
      this.currentScene = sceneId;
      console.log('设置当前场景ID:', sceneId);
      
      // #ifdef MP-WEIXIN
      // 构建返回参数
      const returnParams = encodeURIComponent(JSON.stringify({
        path: this.exitPath,
        scene: sceneId
      }));
      
      this.miniprogramPath = `pages/ar/scene?id=${sceneId}&return_to=${returnParams}`;
      this.appId = this.arConfig.kivicubeAppId;
      this.isWebView = false;
      this.isFromMiniProgram = true;
      
      // 监听小程序消息
      wx.onAppShow((res) => {
        if (res.scene === 1038) { // 从小程序返回
          this.handleReturn();
        }
      });
      // #endif
      
      // #ifndef MP-WEIXIN
      this.isWebView = true;
      // #endif
    },
    
    // 打开小程序
    openMiniProgram() {
      if (!this.currentScene) {
        console.error('当前场景ID为空，无法打开小程序');
        uni.showToast({
          title: '场景信息错误',
          icon: 'none'
        });
        return;
      }
      
      console.log('准备打开小程序，场景ID:', this.currentScene);
      
      // #ifdef MP-WEIXIN
      wx.navigateToMiniProgram({
        appId: this.arConfig.kivicubeAppId, // 修复：使用正确的appId
        path: `pages/ar/scene?id=${this.currentScene}&source=external`,
        envVersion: this.arConfig.envVersion || 'release', // 添加默认环境版本
        success: () => {
          console.log('打开小程序成功，场景ID:', this.currentScene);
          // 监听返回
          this.listenForReturn();
        },
        fail: (err) => {
          console.error('打开小程序失败:', err);
          console.log('失败详情:', {
            appId: this.arConfig.kivicubeAppId,
            scene: this.currentScene,
            error: err
          });
          
          uni.showToast({
            title: '打开失败，请重试',
            icon: 'none'
          });
        }
      });
      // #endif
      
      // #ifndef MP-WEIXIN
      // 非微信小程序环境，提示用户
      uni.showToast({
        title: '请在微信小程序中使用',
        icon: 'none'
      });
      // #endif
    },
    
    // 监听返回
    listenForReturn() {
      // #ifdef MP-WEIXIN
      wx.onAppShow((res) => {
        if (res.scene === 1038) { // 从其他小程序返回
          console.log('从AR小程序返回');
          // 直接返回上一页
          setTimeout(() => {
            uni.navigateBack();
          }, 100);
        }
      });
      // #endif
    },
    
    handleMessage(event) {
      console.log('收到消息:', event);
    },
    
    handleError(err) {
      console.error('加载错误:', err);
      this.showError('加载失败', '无法加载AR体验，请检查网络连接后重试', true);
    },
    
    // 检查URL是否有效
    isValidUrl(url) {
      // 检查是否为空、null、undefined
      if (!url) {
        console.log('URL为空:', url);
        return false;
      }
      
      // 去除首尾空格后检查
      const trimmedUrl = url.toString().trim();
      if (!trimmedUrl) {
        console.log('URL去除空格后为空:', trimmedUrl);
        return false;
      }
      
      // 检查是否为占位符或无效字符串
      const invalidPatterns = [
        'null', 'undefined', 'NaN', '', ' ',
        'javascript:void(0)', '#', 'about:blank'
      ];
      
      if (invalidPatterns.includes(trimmedUrl.toLowerCase())) {
        console.log('URL为无效模式:', trimmedUrl);
        return false;
      }
      
      // 检查基本URL格式（可选，较宽松的检查）
      try {
        // 如果不是以http或https开头，可能是相对路径或特殊协议
        if (trimmedUrl.startsWith('http://') || trimmedUrl.startsWith('https://')) {
          // 尝试创建URL对象来验证格式
          new URL(trimmedUrl);
        } else if (trimmedUrl.startsWith('//')) {
          // 协议相对URL
          new URL('https:' + trimmedUrl);
        } else if (trimmedUrl.startsWith('/')) {
          // 相对路径，认为有效
          return true;
        } else if (trimmedUrl.includes('kivicube.com') || trimmedUrl.includes('.')) {
          // 包含域名的情况，尝试补充协议
          new URL('https://' + trimmedUrl);
        }
        
        console.log('URL验证通过:', trimmedUrl);
        return true;
      } catch (error) {
        console.log('URL格式验证失败:', trimmedUrl, error.message);
        // 即使格式验证失败，如果包含常见的AR平台域名，仍然尝试加载
        const validDomains = ['kivicube.com', 'ar.qq.com', 'reality.ar'];
        for (const domain of validDomains) {
          if (trimmedUrl.toLowerCase().includes(domain)) {
            console.log('包含有效AR域名，允许加载:', trimmedUrl);
            return true;
          }
        }
        return false;
      }
    },
    
    // 显示错误状态
    showError(title, message, canRetry = false) {
      this.hasError = true;
      this.errorTitle = title;
      this.errorMessage = message;
      this.canRetry = canRetry;
      this.isWebView = false; // 隐藏webview
    },
    
    // 重试加载
    handleRetry() {
      this.hasError = false;
      this.errorTitle = '';
      this.errorMessage = '';
      this.canRetry = false;
      
      // 重新检查URL有效性
      if (!this.isValidUrl(this.url)) {
        this.showError('链接无效', '云端数据表中的链接字段为空或格式不正确，请联系管理员检查数据配置', false);
        return;
      }
      
      // 重新加载
      if (this.url) {
        if (this.url.includes('kivicube.com/scenes/')) {
          const sceneId = this.url.split('/').pop();
          this.handleKivicubeScene(sceneId);
        } else {
          this.isWebView = true;
        }
      }
    },
    

  }
};
</script>

<style lang="scss">
.ar-container {
  display: flex;
  flex-direction: column;
  height: 100vh;
  background-color: #000000;
  
  /* 导航栏 */
  .nav-bar {
    background: rgba(0, 0, 0, 0.6);
    backdrop-filter: blur(10px);
    padding: 10px 20px;
    display: flex;
    align-items: center;
    height: 44px;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 100;
    
    .back-btn {
      width: 40px;
      height: 40px;
      display: flex;
      align-items: center;
      justify-content: center;
      position: absolute;
      left: 5px;
      z-index: 2;
    }
    
    .title {
      color: #fff;
      font-size: 18px;
      font-weight: bold;
      width: 100%;
      text-align: center;
      letter-spacing: 1px;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
  }
  
  .miniprogram-container {
    flex: 1;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
    margin-top: calc(44px + var(--status-bar-height));
    
    .ar-button {
      background: linear-gradient(135deg, #1E88E5, #00ACC1);
      color: #FFFFFF;
      padding: 15px 40px;
      border-radius: 25px;
      font-size: 18px;
      font-weight: bold;
      border: none;
      box-shadow: 0 4px 15px rgba(30, 136, 229, 0.3);
      transition: all 0.3s ease;
      
      &:active {
        transform: scale(0.95);
        box-shadow: 0 2px 10px rgba(30, 136, 229, 0.2);
      }
    }
  }
  
  web-view {
    flex: 1;
    width: 100vw;
    height: 100vh;
    background-color: #000000;
  }
  
  /* 错误状态 */
  .error-container {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, #1a1a1a, #2d2d2d);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 99;
    padding: 40rpx;
    
    .error-content {
      background: rgba(255, 255, 255, 0.05);
      border-radius: 20rpx;
      padding: 60rpx 40rpx;
      text-align: center;
      max-width: 600rpx;
      width: 100%;
      backdrop-filter: blur(10px);
      border: 1px solid rgba(255, 255, 255, 0.1);
      
      .error-title {
        display: block;
        font-size: 36rpx;
        font-weight: bold;
        color: #FFFFFF;
        margin: 30rpx 0 20rpx;
        line-height: 1.4;
      }
      
      .error-message {
        display: block;
        font-size: 28rpx;
        color: rgba(255, 255, 255, 0.7);
        line-height: 1.6;
        margin-bottom: 50rpx;
      }
      
      .error-actions {
        display: flex;
        gap: 20rpx;
        justify-content: center;
        flex-wrap: wrap;
        
        button {
          padding: 24rpx 40rpx;
          border-radius: 25rpx;
          font-size: 28rpx;
          font-weight: 600;
          border: none;
          min-width: 160rpx;
          transition: all 0.3s ease;
          
          &.retry-btn {
            background: linear-gradient(135deg, #1E88E5, #00ACC1);
            color: #FFFFFF;
            box-shadow: 0 8rpx 30rpx rgba(30, 136, 229, 0.3);
            
            &:active {
              transform: scale(0.95);
              box-shadow: 0 4rpx 20rpx rgba(30, 136, 229, 0.4);
            }
          }
          
          &.back-btn-error {
            background: rgba(255, 255, 255, 0.1);
            color: #FFFFFF;
            border: 1px solid rgba(255, 255, 255, 0.2);
            
            &:active {
              transform: scale(0.95);
              background: rgba(255, 255, 255, 0.15);
            }
          }
        }
      }
    }
  }
}


</style> 