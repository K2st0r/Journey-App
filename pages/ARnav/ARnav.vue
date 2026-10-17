<template>
	<view class="ar-nav-container" @touchstart="handlePageTouch">
		<!-- 背景图 -->
		<view class="backdrop">
			<view class="overlay"></view>
			<view class="welcome-text">
				<text class="main-text" @tap="titleClickHandler">🧭 AR步行导航</text>
				<text class="sub-text">沉浸式导航体验，精准找到目的地</text>
			</view>
			<!-- 中国风装饰元素 -->
			<view class="chinese-decoration">
				<view class="cloud-1"></view>
				<view class="cloud-2"></view>
				<view class="mountain-1"></view>
				<view class="mountain-2"></view>
			</view>
		</view>
		
		<!-- 位置信息区域 -->
		<view class="location-section">
			<!-- 位置信息提示区域 -->
			<view class="location-info" v-if="hasLocation">
				<view class="location-indicator">
					<uni-icons type="location-filled" size="18" color="#1E88E5"></uni-icons>
					<text>{{ locationText }}</text>
				</view>
			</view>
			
			<!-- 定位权限被拒绝提示 -->
			<view class="location-permission-prompt" v-if="showLocationPrompt">
				<view class="prompt-content">
					<view class="prompt-header">
						<uni-icons type="location" size="32" color="#FF6D00"></uni-icons>
						<text class="prompt-title">需要定位权限</text>
					</view>
					<text class="prompt-desc">AR导航需要获取您的位置信息来提供精准的导航服务</text>
					<view class="prompt-buttons">
						<button class="retry-btn" @tap="retryLocation">重新尝试</button>
						<button class="settings-btn" @tap="openSystemSettings">开启定位</button>
					</view>
				</view>
			</view>
			
			<!-- 位置未获取提示 -->
			<view class="location-alert" v-if="!hasLocation && !isLocating && !showLocationPrompt && !locationPermissionDenied">
				<view class="alert-content">
					<uni-icons type="info-filled" size="20" color="#FFA000"></uni-icons>
					<text>未获取到您的位置信息，请开启定位权限</text>
					<button class="enable-location-btn" @tap="getUserLocation">开启定位</button>
				</view>
			</view>
			
			<!-- 定位中提示 -->
			<view class="location-loading" v-if="isLocating && !hasLocation">
				<view class="loading-spinner"></view>
				<text>定位中，请稍候...</text>
			</view>
		</view>

		<!-- 手绘地图 -->
		<view class="map-section">
			<view class="map-container" @tap="expandMap">
				<image class="map-image" src="/static/map/map-3.jpeg" mode="aspectFill"></image>
				<view class="expand-button">
					<uni-icons type="eye" size="18" color="#fff"></uni-icons>
					<text>查看全图</text>
				</view>
			</view>
		</view>

		<!-- 景点列表 -->
		<view class="spots-section">
			<view class="title">
				<view class="left">
					<text class="icon">📍</text>
					周边景点
				</view>
				<view class="right" @tap="refreshSpots">
					<text>刷新</text>
					<uni-icons type="refresh" size="14" color="#fff"></uni-icons>
				</view>
			</view>
			
			<!-- 加载状态 -->
			<view class="loading-container" v-if="isLoading">
				<view class="loading-spinner"></view>
				<text class="loading-text">加载中...</text>
			</view>
			
			<!-- 列表 -->
			<view class="spot-list" v-else>
				<view class="spot-item" v-for="(item, index) in spots" :key="index" @tap="viewSpotDetail(item)">
					<view class="left">
						<image :src="getImageUrl(item.image)" mode="aspectFill"></image>
						<view class="distance-tag">
							<uni-icons type="location" size="12" color="#fff"></uni-icons>
							<text>{{ formatDistance(item.distance) }}</text>
						</view>
					</view>
					<view class="right">
						<view class="title-row">
							<text class="title">{{ item.name }}</text>
						</view>
						<view class="action-row">
							<button class="detail-btn" @tap.stop="viewSpotDetail(item)">
								<uni-icons type="info" size="14" color="#1E88E5"></uni-icons>
								详情
							</button>
							<button class="ar-nav-btn" @tap.stop="startARNavigation(item)">
								<uni-icons type="compass" size="14" color="#fff"></uni-icons>
								AR导航
							</button>
						</view>
					</view>
				</view>
				
				<!-- 无数据提示 -->
				<view class="empty-tip" v-if="spots.length === 0">
					<uni-icons type="search" size="80" color="#ccc"></uni-icons>
					<text>附近暂无景点数据</text>
					<button class="refresh-btn" @tap="refreshSpots">重新获取</button>
				</view>
			</view>
		</view>
		
		<!-- 底部提示 -->
		<view class="bottom-tip" v-if="showBottomTip" :style="{ opacity: bottomTipOpacity }">
			<text>点击"AR导航"按钮开始沉浸式导航体验</text>
		</view>
		
		<!-- AI助手悬浮球 -->
		<view class="floating-ai-assistant" @tap="openAIAssistant">
			<view class="floating-button">
				<image src="/static/ai/xiaoyo.png" mode="aspectFit" class="ai-avatar"></image>
			</view>
			<view class="floating-hint">AI助手</view>
		</view>
		
		<!-- 底部装饰 -->
		<view class="bottom-decor"></view>

		<!-- 导航选择弹窗（底部弹窗样式） -->
		<view class="navigation-picker" v-if="showCustomNavigationDialog">
			<view class="picker-mask" @tap="closeNavigationDialog" @touchmove.stop.prevent></view>
			<view class="picker-content" :class="{'picker-content-show': showCustomNavigationDialog}">
				<view class="picker-header">
					<text class="picker-title">选择导航应用</text>
					<view class="picker-close" @tap="closeNavigationDialog">
						<text class="close-icon">×</text>
					</view>
				</view>
				<view class="picker-body">
					<view class="nav-item recommended" @tap="chooseBaiduMap">
						<view class="nav-icon">
							<image src="/static/nav/baidu.png" mode="aspectFit" class="map-icon"></image>
						</view>
						<view class="nav-info">
							<text class="nav-name">百度地图</text>
							<text class="nav-desc">步行导航</text>
						</view>
						<view class="recommend-badge">推荐</view>
					</view>
					
					<view class="nav-item" @tap="chooseAmapMap">
						<view class="nav-icon">
							<image src="/static/nav/gaode.png" mode="aspectFit" class="map-icon"></image>
						</view>
						<view class="nav-info">
							<text class="nav-name">高德地图</text>
							<text class="nav-desc">步行导航</text>
						</view>
					</view>
				</view>
			</view>
		</view>

		<!-- 清新纯白下载提示弹窗 -->
		<view class="download-overlay" v-if="showDownloadDialog" @tap="closeDownloadDialog">
			<view class="download-dialog" @tap.stop>
				<view class="download-content">
					<view class="download-icon">
						<image v-if="downloadInfo.appName === '百度地图'" src="/static/nav/baidu.png" mode="aspectFit" class="app-logo"></image>
						<image v-else-if="downloadInfo.appName === '高德地图'" src="/static/nav/gaode.png" mode="aspectFit" class="app-logo"></image>
						<view v-else class="default-icon">{{ downloadInfo.appName ? downloadInfo.appName.charAt(0) : '应' }}</view>
					</view>
					<view class="download-title">需要安装{{ downloadInfo.appName }}</view>
					<view class="download-desc">为了获得最佳的导航体验，请先安装{{ downloadInfo.appName }}应用</view>
					<view class="download-buttons">
						<view class="btn-cancel" @tap="closeDownloadDialog">取消</view>
						<view class="btn-download" @tap="confirmDownload">去下载</view>
					</view>
				</view>
			</view>
		</view>

		<!-- AI助手全屏模态框 -->
		<view class="ai-modal" v-if="showAIModal" @tap="closeAIModal">
			<view class="ai-modal-content" @tap.stop>
				<view class="ai-modal-header">
					<view class="ai-modal-left">
						<view class="ai-modal-back" @tap="goBackInWebview">
							<uni-icons type="back" size="20" color="#ffffff"></uni-icons>
						</view>
						<view class="ai-modal-title">AI智能助手</view>
					</view>
					<view class="ai-modal-close" @tap="closeAIModal">
						<uni-icons type="close" size="24" color="#ffffff"></uni-icons>
					</view>
				</view>
				<view class="ai-modal-body">
					<!-- 加载指示器 -->
					<view class="ai-loading-overlay" v-if="aiWebviewLoading">
						<view class="ai-loading-content">
							<view class="ai-loading-spinner"></view>
							<text class="ai-loading-text">AI助手加载中...</text>
						</view>
					</view>
					<!-- webview -->
					<web-view :src="aiAssistantUrl" class="ai-webview" @load="onWebviewLoad" @error="onWebviewError"></web-view>
				</view>
			</view>
		</view>
	</view>
</template>

<script>
	import api from '@/api/index.js';
	import imageCache from '@/utils/imageCache.js';
	
	/**
	 * AR导航页面
	 * 
	 * 距离计算说明：
	 * 1. 景点经纬度来源：从buildings数据表中获取，通过getBuildingList API接口返回
	 * 2. 用户位置：通过uni.getLocation高精度定位API获取当前设备的经纬度
	 * 3. 距离计算：使用Haversine公式计算两个经纬度坐标之间的球面距离
	 * 4. 为提高准确性，应用了距离调整因子(1.2)，补偿定位和实际距离的偏差
	 */
	export default {
		data() {
			return {
				spots: [], // 景点数据
				isLoading: true, // 加载状态
				isLocating: false, // 定位状态
				hasLocation: false, // 是否已获取位置
				userLocation: {
					latitude: 35.461583000000005,
					longitude: 119.54130499999997
				},
				locationText: '正在获取位置...',
				baseURL: 'https://api.zwolno.icu',
				locationTimer: null, // 定位定时器
				page: 1,
				pageSize: 10,
				distanceAdjustmentFactor: 1.2, // 距离调整因子，由于定位不准，实际距离通常比计算距离大
				isDebugMode: false, // 调试模式，用于显示原始经纬度
				titleClickCount: 0, // 标题点击计数
				titleClickTimer: null, // 计数重置定时器
				highPrecisionLocation: true, // 默认开启高精度定位
				locationFailCount: 0, // 定位失败次数
				showBottomTip: true, // 控制底部提示是否显示
				bottomTipOpacity: 1, // 底部提示透明度
				bottomTipTimer: null, // 底部提示淡出定时器
				locationPermissionDenied: false, // 定位权限是否被拒绝
				showLocationPrompt: false, // 是否显示定位权限提示
				// AI助手相关
				showAIModal: false, // 控制AI助手模态框显示
				aiAssistantUrl: 'https://www.zwolno.icu/174766490011645/apps/174772464740127?spm=a2ty02.30276013.0.0.714c74a1ydqZEA',
				aiWebviewLoading: true, // AI助手webview加载状态
				
				// 导航选择相关
				showCustomNavigationDialog: false, // 控制自定义导航选择弹窗
				navigationParams: {}, // 导航参数
				showDownloadDialog: false, // 控制下载提示弹窗
				downloadInfo: {} // 下载信息
			}
		},
		onLoad() {
			// 检查图片缓存
			imageCache.checkImageCache();
			
			// 页面加载时直接获取位置
			this.getUserLocation();
		},
		onShow() {
			// 页面显示时尝试更新位置
			if (!this.hasLocation) {
				this.getUserLocation();
			} else {
				// 静默更新位置
				this.silentUpdateLocation();
			}
			
			// 如果之前显示了权限提示，重新检测权限状态
			if (this.showLocationPrompt) {
				console.log('检测权限状态，重新尝试获取定位');
				setTimeout(() => {
					this.retryLocation();
				}, 500); // 延迟500ms确保页面完全显示
			}
		},
		onUnload() {
			// 页面卸载时清除定时器
			this.clearLocationTimer();
		},

		// 监听返回键
		onBackPress() {
			// 如果自定义导航弹窗是打开状态，先关闭弹窗
			if (this.showCustomNavigationDialog) {
				this.closeNavigationDialog();
				return true; // 阻止默认返回行为
			}
			
			// 如果下载弹窗是打开状态，先关闭弹窗
			if (this.showDownloadDialog) {
				this.closeDownloadDialog();
				return true; // 阻止默认返回行为
			}
			
			// 如果AI助手模态框是打开状态，先关闭模态框
			if (this.showAIModal) {
				this.closeAIModal();
				return true; // 阻止默认返回行为
			}
			return false; // 允许默认返回行为
		},
		// 下拉刷新
		onPullDownRefresh() {
			this.refreshSpots();
		},
		methods: {
			// 获取用户位置
			getUserLocation() {
				this.isLocating = true;
				
				// 设置超时
				const locationTimeout = setTimeout(() => {
					this.isLocating = false;
					// 定位超时也可能是权限问题，增加失败计数
					this.locationFailCount++;
					if (this.locationFailCount >= 2) {
						// 超时多次，可能是权限问题
						this.locationPermissionDenied = true;
						this.showLocationPrompt = true;
						console.log('定位多次超时，可能是权限问题，显示权限引导');
					} else {
						console.log('定位超时，自动重试中...');
					}
				}, 15000);  // 15秒超时
				
				// 默认使用普通定位
				this.getNormalLocation(locationTimeout);
				
				/* 暂时注释掉高精度定位功能
				// 高精度定位
				if (this.highPrecisionLocation) {
					this.getHighPrecisionLocation(locationTimeout);
				} else {
					this.getNormalLocation(locationTimeout);
				}
				*/
			},
			
			// 高精度定位方法
			getHighPrecisionLocation(timeoutId) {
				/* 暂时注释掉高精度定位功能
				uni.getLocation({
					type: 'gcj02',
					geocode: true, // 开启地理编码
					altitude: true, // 获取海拔信息
					highAccuracyExpireTime: 8000, // 高精度定位超时时间
					isHighAccuracy: true, // 开启高精度定位
					success: res => {
						this.handleLocationSuccess(res, timeoutId);
						// 重置失败计数
						this.locationFailCount = 0;
					},
					fail: err => {
						console.error('高精度定位失败:', err);
						// 高精度失败后尝试普通定位
						this.locationFailCount++;
						
						if (this.locationFailCount >= 2) {
							// 连续失败两次，降级到普通定位
							console.log('高精度定位连续失败，降级到普通定位');
							this.highPrecisionLocation = false;
							uni.showToast({
								title: '已切换到普通定位',
								icon: 'none'
							});
							this.getNormalLocation(timeoutId);
						} else {
							this.handleLocationFail(err, timeoutId);
						}
					}
				});
				*/
				// 默认调用普通定位
				this.getNormalLocation(timeoutId);
			},
			
			// 普通精度定位方法
			getNormalLocation(timeoutId) {
				// 首先尝试带地理编码的定位
				uni.getLocation({
					type: 'gcj02',
					geocode: true, // 开启地理编码
					success: res => {
						console.log('带地理编码的定位成功');
						this.handleLocationSuccess(res, timeoutId);
					},
					fail: err => {
						console.log('带地理编码的定位失败:', err);
						// 如果地理编码定位失败，尝试不带地理编码的定位
						this.getLocationWithoutGeocode(timeoutId);
					}
				});
			},
			
			// 不带地理编码的定位方法（备用方案）
			getLocationWithoutGeocode(timeoutId) {
				console.log('尝试不带地理编码的定位');
				uni.getLocation({
					type: 'gcj02',
					// 不开启地理编码，只获取经纬度
					success: res => {
						console.log('不带地理编码的定位成功');
						// 手动添加一个标记，表示这是没有地理编码的结果
						res.isWithoutGeocode = true;
						this.handleLocationSuccess(res, timeoutId);
					},
					fail: err => {
						console.log('不带地理编码的定位也失败:', err);
						this.handleLocationFail(err, timeoutId);
					}
				});
			},
			
			// 定位成功处理
			handleLocationSuccess(res, timeoutId) {
				// 清除超时定时器
				if (timeoutId) {
					clearTimeout(timeoutId);
				}
				
				console.log('获取位置成功:', res);
				console.log('定位精度:', res.accuracy ? `${res.accuracy}米` : '未知');
				console.log('地理编码信息:', res.address);
				
				// 如果精度太低，可能提示用户
				if (res.accuracy && res.accuracy > 100) {
					console.log('警告: 定位精度较低，可能影响导航准确性');
				}
				
				// 更新位置信息
				this.userLocation.latitude = res.latitude;
				this.userLocation.longitude = res.longitude;
				this.hasLocation = true;
				
				// 重置权限相关状态
				this.locationPermissionDenied = false;
				this.showLocationPrompt = false;
				this.locationFailCount = 0;
				
				// 更新位置文本 - 增强地理编码处理
				this.updateLocationText(res);
				
				// 加载数据
				this.loadSpots();
				
				// 开启位置更新定时器
				this.startLocationTimer();
				
				// 定位成功后结束定位状态
				this.isLocating = false;
			},
			
			// 更新位置文本显示
			updateLocationText(res) {
				console.log('开始更新位置文本, 地理编码数据:', res.address);
				console.log('是否为无地理编码定位:', res.isWithoutGeocode);
				
				// 如果是不带地理编码的定位，直接使用坐标方案
				if (res.isWithoutGeocode) {
					this.locationText = this.getLocationByCoordinates(res.latitude, res.longitude);
					console.log('无地理编码定位，使用坐标方案:', this.locationText);
				}
				// 优先使用地理编码信息
				else if (res.address) {
					const address = res.address;
					console.log('地理编码详细信息:', address);
					
					// 构建地址字符串，优先显示有意义的信息
					let locationParts = [];
					
					// 添加省份（如果不是直辖市）
					if (address.province && !['北京市', '上海市', '天津市', '重庆市'].includes(address.province)) {
						locationParts.push(address.province);
					}
					
					// 添加城市
					if (address.city && address.city !== address.province) {
						locationParts.push(address.city);
					}
					
					// 添加区县
					if (address.district) {
						locationParts.push(address.district);
					}
					
					// 添加街道或更具体位置
					if (address.street) {
						locationParts.push(address.street);
					} else if (address.streetNumber) {
						locationParts.push(address.streetNumber);
					}
					
					// 如果有有效的地址部分，组合显示
					if (locationParts.length > 0) {
						this.locationText = locationParts.join(' ');
						console.log('使用地理编码地址:', this.locationText);
					} else {
						// 地理编码返回了address对象但内容为空
						this.locationText = this.getLocationByCoordinates(res.latitude, res.longitude);
						console.log('地理编码内容为空，使用坐标:', this.locationText);
					}
				} else {
					// 没有地理编码信息，使用坐标显示
					this.locationText = this.getLocationByCoordinates(res.latitude, res.longitude);
					console.log('无地理编码，使用坐标显示:', this.locationText);
				}
				
				// 在调试模式下显示更多信息
				if (this.isDebugMode) {
					if (res.accuracy) {
						this.locationText += ` (精度:${res.accuracy.toFixed(1)}米)`;
					}
					this.locationText += ` [${res.latitude.toFixed(6)},${res.longitude.toFixed(6)}]`;
				}
				
				console.log('最终位置文本:', this.locationText);
			},
			
			// 根据坐标获取大概位置（备用方案）
			getLocationByCoordinates(lat, lng) {
				// 简单的坐标范围判断，提供基本的位置信息
				// 这里可以根据项目实际需求定制不同区域的判断逻辑
				
				// 日照市大致坐标范围判断
				if (lat >= 35.0 && lat <= 36.0 && lng >= 118.5 && lng <= 120.0) {
					// 进一步细分日照市区域
					if (lat >= 35.4 && lat <= 35.5 && lng >= 119.4 && lng <= 119.6) {
						return '山东省 日照市 东港区'; // 市中心区域
					} else if (lat >= 35.1 && lat <= 35.4 && lng >= 119.2 && lng <= 119.8) {
						return '山东省 日照市 岚山区'; // 南部区域
					} else {
						return '山东省 日照市'; // 其他日照区域
					}
				}
				
				// 山东省范围
				if (lat >= 34.0 && lat <= 38.5 && lng >= 114.0 && lng <= 122.5) {
					return '山东省';
				}
				
				// 中国范围
				if (lat >= 18.0 && lat <= 54.0 && lng >= 73.0 && lng <= 135.0) {
					return '中国';
				}
				
				// 默认显示坐标
				return `位置: ${lat.toFixed(4)}, ${lng.toFixed(4)}`;
			},
			
			// 定位失败处理
			handleLocationFail(err, timeoutId) {
				// 清除超时定时器
				if (timeoutId) {
					clearTimeout(timeoutId);
				}
				
				console.error('获取位置失败:', err);
				this.isLocating = false;
				
				// 检查是否是权限被拒绝的错误
				if (this.isLocationPermissionDenied(err)) {
					this.locationPermissionDenied = true;
					this.showLocationPrompt = true;
					console.log('定位权限被拒绝，显示权限引导');
					return;
				}
				
				// 增加失败计数
				this.locationFailCount++;
				
				if (this.locationFailCount >= 3) {
					// 连续多次失败，可能是权限问题，显示权限引导
					this.locationPermissionDenied = true;
					this.showLocationPrompt = true;
					this.locationFailCount = 0;
					console.log('定位多次失败，可能是权限问题，显示权限引导');
				} else {
					// 简化错误提示，减少打扰
					console.log('定位失败，自动重试中...');
				}
			},
			
			// 检查是否是定位权限被拒绝的错误
			isLocationPermissionDenied(err) {
				// 检查错误码和错误信息，判断是否是权限问题
				if (!err) return false;
				
				const errorCode = err.errCode || err.code;
				const errorMsg = (err.errMsg || err.message || '').toLowerCase();
				
				// 常见的权限拒绝错误码和信息
				const permissionDeniedCodes = [2, 1002, 1003]; // 权限拒绝相关的错误码
				const permissionDeniedKeywords = ['denied', 'permission', '权限', '拒绝', '禁止', 'authorize'];
				
				// 检查错误码
				if (permissionDeniedCodes.includes(errorCode)) {
					return true;
				}
				
				// 检查错误信息中是否包含权限相关关键词
				return permissionDeniedKeywords.some(keyword => errorMsg.includes(keyword));
			},
			
			// 切换定位精度模式
			toggleLocationPrecision() {
				this.highPrecisionLocation = !this.highPrecisionLocation;
				console.log(this.highPrecisionLocation ? '已开启高精度定位' : '已切换到普通定位');
				
				// 重新获取位置
				this.getUserLocation();
			},
			
			// 开启系统设置
			openSystemSettings() {
				console.log('用户点击开启定位，尝试打开系统设置');
				
				try {
					// 尝试打开应用设置页
					uni.openAppAuthorizeSetting({
						success: (res) => {
							console.log('打开授权设置页成功');
							// 隐藏权限提示
							this.showLocationPrompt = false;
						},
						fail: (err) => {
							console.error('打开授权设置页失败:', err);
							// 尝试其他方式
							this.openLocationSettings();
						}
					});
				} catch (e) {
					console.error('openAppAuthorizeSetting 不支持:', e);
					// 尝试其他方式
					this.openLocationSettings();
				}
			},
			
			// 打开定位设置的替代方案
			openLocationSettings() {
				uni.showModal({
					title: '开启定位权限',
					content: '请前往系统设置 > 隐私与安全 > 定位服务，开启此应用的定位权限',
					confirmText: '去设置',
					cancelText: '稍后',
					success: (res) => {
						if (res.confirm) {
							// 某些平台支持直接打开设置
							try {
								// #ifdef APP-PLUS
								plus.runtime.openURL('app-settings:');
								// #endif
								
								// #ifdef H5
								uni.showToast({
									title: '请在浏览器设置中允许定位',
									icon: 'none',
									duration: 3000
								});
								// #endif
							} catch (e) {
								console.error('无法自动打开设置:', e);
							}
						}
						// 隐藏权限提示
						this.showLocationPrompt = false;
					}
				});
			},
			
			// 重新尝试获取定位
			retryLocation() {
				console.log('用户点击重新获取定位');
				this.locationPermissionDenied = false;
				this.showLocationPrompt = false;
				this.locationFailCount = 0;
				this.getUserLocation();
			},
			
			// 加载景点数据
			loadSpots() {
				if (!this.hasLocation) {
					console.log('正在获取位置信息，请稍候...');
					return;
				}
				
				this.isLoading = true;
				
				// 调用API获取建筑数据，包含景点名称、经纬度等信息
				api.buildings.getBuildingList({
					page: this.page,
					page_size: this.pageSize
				})
					.then(res => {
						console.log('景点数据:', res);
						this.isLoading = false;
						
						if (res && res.code === 200 && res.data && res.data.buildings) {
							// 处理数据并计算距离
							const buildings = res.data.buildings;
							const spotsWithDistance = buildings.map(building => {
								const defaultImage = '/static/spot-default.png';
								let imageUrl = defaultImage;
								
								if (building.image) {
									if (building.image.startsWith('http')) {
										imageUrl = building.image;
									} else if (building.image.startsWith('/')) {
										imageUrl = `${this.baseURL}${building.image}`;
									} else {
										imageUrl = building.image;
									}
								}
								
								// 计算距离 - 从buildings表获取景点经纬度信息
								let distance = 0;
								if (building.latitude && building.longitude) {
									// 调试模式下输出原始坐标
									if (this.isDebugMode) {
										console.log(`景点[${building.name}] - 坐标: (${building.latitude}, ${building.longitude})`);
										console.log(`用户位置 - 坐标: (${this.userLocation.latitude}, ${this.userLocation.longitude})`);
									}
									
									// 计算距离并应用调整因子
									distance = this.calculateDistance(
										this.userLocation.latitude,
										this.userLocation.longitude,
										building.latitude, // 景点纬度，来自buildings表
										building.longitude // 景点经度，来自buildings表
									) * this.distanceAdjustmentFactor; // 应用调整因子
								}
								
								return {
									id: building.id,
									name: building.name || '未命名景点',
									image: imageUrl,
									latitude: building.latitude, // 保存景点纬度
									longitude: building.longitude, // 保存景点经度
									distance: distance, // 千米
									rawDistance: distance / this.distanceAdjustmentFactor // 保存原始距离用于调试
								};
							});
							
							// 按距离排序
							this.spots = spotsWithDistance.sort((a, b) => a.distance - b.distance);
							
							// 成功获取数据
							if (this.spots.length === 0) {
								uni.showToast({
									title: '附近暂无景点',
									icon: 'none'
								});
							}
						} else {
							uni.showToast({
								title: res?.message || '获取数据失败',
								icon: 'none'
							});
						}
						
						// 停止下拉刷新
						uni.stopPullDownRefresh();
					})
					.catch(err => {
						console.error('请求景点数据出错:', err);
						this.isLoading = false;
						uni.showToast({
							title: '网络请求失败',
							icon: 'none'
						});
						uni.stopPullDownRefresh();
					});
			},
			
			// 刷新景点列表
			refreshSpots() {
				// 先更新位置
				this.getUserLocation();
				
				// 重置页码并加载
				this.page = 1;
				this.loadSpots();
			},
			
			// 格式化距离显示
			formatDistance(distance) {
				if (!distance || isNaN(distance)) {
					return '未知距离';
				}
				
				// 距离精确到小数点后一位
				if (distance < 1) {
					// 如果小于1公里，显示为米
					return `${Math.round(distance * 1000)}米`;
				} else if (distance < 10) {
					// 如果小于10公里，保留一位小数
					return `${distance.toFixed(1)}公里`;
				} else {
					// 如果大于10公里，显示整数
					return `${Math.round(distance)}公里`;
				}
			},
			
			// 开始AR导航
			startARNavigation(spot) {
				if (!spot.latitude || !spot.longitude) {
					uni.showToast({
						title: '景点未设置经纬度，无法导航',
						icon: 'none'
					});
					return;
				}
				
				// 检查是否有用户位置
				if (!this.hasLocation || !this.userLocation.latitude || !this.userLocation.longitude) {
					uni.showToast({
						title: '请先获取您的位置信息',
						icon: 'none'
					});
					return;
				}
				
				uni.showLoading({
					title: '准备导航选项...'
				});
				
				// 准备导航参数
				const startLat = this.userLocation.latitude;
				const startLng = this.userLocation.longitude;
				const endLat = spot.latitude;
				const endLng = spot.longitude;
				const startName = '我的位置';
				const endName = spot.name || '目的地';
				
				// 获取系统信息
				const systemInfo = uni.getSystemInfoSync();
				const platform = systemInfo.platform;
				
				console.log('准备启动导航:', {
					platform,
					start: `${startLat},${startLng}`,
					end: `${endLat},${endLng}`,
					spotName: endName
				});
				
				// 延迟执行，确保loading显示
				setTimeout(() => {
					this.showNavigationChoiceDialog(platform, startLat, startLng, endLat, endLng, startName, endName);
				}, 300);
						},
			
						// 显示导航选择对话框
			showNavigationChoiceDialog(platform, startLat, startLng, endLat, endLng, startName, endName) {
				uni.hideLoading(); // 隐藏loading
				
				// 保存导航参数
				this.navigationParams = {
					platform,
					startLat,
					startLng,
					endLat,
					endLng,
					startName,
					endName
				};
				
				// 显示导航选择弹窗
				this.showCustomNavigationDialog = true;
			},
			
			// 关闭导航选择弹窗
			closeNavigationDialog() {
				// 先触发滑出动画，延迟后真正关闭
				setTimeout(() => {
					this.showCustomNavigationDialog = false;
					this.navigationParams = {};
				}, 200);
			},
			
			// 选择百度地图
			chooseBaiduMap() {
				const params = this.navigationParams;
				// 立即关闭弹窗
				this.showCustomNavigationDialog = false;
				this.navigationParams = {};
				// 执行导航
				this.executeBaiduNavigation(params.platform, params.startLat, params.startLng, params.endLat, params.endLng, params.startName, params.endName);
			},
			
			// 选择高德地图
			chooseAmapMap() {
				const params = this.navigationParams;
				// 立即关闭弹窗
				this.showCustomNavigationDialog = false;
				this.navigationParams = {};
				// 执行导航
				this.executeAmapNavigation(params.platform, params.startLat, params.startLng, params.endLat, params.endLng, params.startName, params.endName);
			},
			
			// 显示下载弹窗
			showDownloadPrompt(appName, platform, downloadUrl) {
				this.downloadInfo = {
					appName,
					platform,
					downloadUrl
				};
				this.showDownloadDialog = true;
			},
			
			// 关闭下载弹窗
			closeDownloadDialog() {
				this.showDownloadDialog = false;
				this.downloadInfo = {};
			},
			
			// 确认下载
			confirmDownload() {
				const downloadUrl = this.downloadInfo.downloadUrl;
				
				// #ifdef APP-PLUS
				plus.runtime.openURL(downloadUrl, (error) => {
					console.error('打开下载页面失败:', error);
					uni.showToast({
						title: '无法打开下载页面',
						icon: 'none'
					});
				});
				// #endif
				
				// #ifdef H5
				window.open(downloadUrl, '_blank');
				// #endif
				
				// #ifdef MP
				// 小程序中无法直接打开外部链接，提示用户
				uni.showToast({
					title: '请在浏览器中搜索并下载',
					icon: 'none',
					duration: 3000
				});
				// #endif
				
				this.closeDownloadDialog();
			},
			
			// 打开百度地图导航（首选方案）    
			openBaiduNavigation(platform, startLat, startLng, endLat, endLng, startName, endName) {
				// 直接执行百度地图导航，不再显示距离检查弹窗
				this.executeBaiduNavigation(platform, startLat, startLng, endLat, endLng, startName, endName);
			},
			
			// 执行百度地图导航
			executeBaiduNavigation(platform, startLat, startLng, endLat, endLng, startName, endName) {
				// 构建百度地图URL Scheme - 步行导航
				let baiduUrl = '';
				
				if (platform === 'ios') {
					// iOS百度地图URL Scheme - 步行导航（使用景区名称作为目的地）
					baiduUrl = `baidumap://map/direction?origin=${encodeURIComponent(startName)}&destination=${encodeURIComponent(endName)}&mode=walking&src=${encodeURIComponent('智绘日照')}`;
				} else {
					// Android百度地图URL Scheme - 步行导航（使用景区名称作为目的地）
					baiduUrl = `bdapp://map/direction?origin=${encodeURIComponent(startName)}&destination=${encodeURIComponent(endName)}&mode=walking&src=${encodeURIComponent('智绘日照')}`;
				}
				
				console.log('尝试打开百度地图 - 步行导航:', baiduUrl);
				
				// 尝试打开百度地图
				// #ifdef APP-PLUS
				plus.runtime.openURL(baiduUrl, (res) => {
					// 打开失败，可能是没有安装百度地图
					uni.hideLoading();
					console.log('打开百度地图失败:', res);
					
					// 显示美化的下载弹窗
					const downloadUrl = platform === 'ios' ? 
						'https://apps.apple.com/cn/app/id452186370' : 
						'https://map.baidu.com/mobile/';
					this.showDownloadPrompt('百度地图', platform, downloadUrl);
				}, (res) => {
					// 打开成功，延迟检查是否真的进入了步行导航
					console.log('成功打开百度地图:', res);
					setTimeout(() => {
						uni.hideLoading();
						uni.showToast({
							title: '百度地图已启动',
							icon: 'success',
							duration: 1500
						});
					}, 1000); // 给百度地图1秒启动时间
				});
				// #endif
				
				// #ifdef H5
				// H5环境下直接跳转到百度地图web版 - 步行导航
				const webUrl = `https://api.map.baidu.com/direction?origin=${startLat},${startLng}&destination=${endLat},${endLng}&mode=walking&region=日照&output=html&src=${encodeURIComponent('智绘日照')}&origin_name=${encodeURIComponent(startName)}&destination_name=${encodeURIComponent(endName)}`;
				
				try {
					window.open(webUrl, '_blank');
					uni.hideLoading();
					uni.showToast({
						title: '已启动百度导航',
						icon: 'success',
						duration: 2000
					});
				} catch (error) {
					uni.hideLoading();
					console.error('H5打开百度地图失败:', error);
					this.showDownloadPrompt('百度地图', 'h5', 'https://map.baidu.com/mobile/');
				}
				// #endif
				
				// #ifdef MP
				// 小程序环境
				uni.hideLoading();
				this.showMiniProgramNavigation(startLat, startLng, endLat, endLng, endName);
				// #endif
			},
			
			// 显示百度地图下载或其他选项
			showBaiduDownloadOrAlternative(platform, startLat, startLng, endLat, endLng, startName, endName) {
				uni.showModal({
					title: '需要安装百度地图',
					content: '检测到您尚未安装百度地图APP，是否下载安装或选择其他导航方式？',
					confirmText: '下载百度地图',
					cancelText: '其他方式',
					success: (res) => {
						if (res.confirm) {
							this.downloadBaiduMap(platform);
						} else {
							// 显示其他导航选项
							this.showNavigationOptions(platform, startLat, startLng, endLat, endLng, startName, endName);
						}
					}
				});
			},
			
			// 下载百度地图
			downloadBaiduMap(platform) {
				let downloadUrl = '';
				
				if (platform === 'ios') {
					// iOS App Store
					downloadUrl = 'https://apps.apple.com/cn/app/id452186370';
				} else if (platform === 'android') {
					// Android应用商店 - 百度地图官网
					downloadUrl = 'https://map.baidu.com/mobile/';
				} else {
					// H5或其他平台
					downloadUrl = 'https://map.baidu.com/mobile/';
				}
				
				console.log('跳转到百度地图下载页面:', downloadUrl);
				
				// #ifdef APP-PLUS
				plus.runtime.openURL(downloadUrl, (error) => {
					console.error('打开百度地图下载页面失败:', error);
					uni.showToast({
						title: '无法打开下载页面',
						icon: 'none'
					});
				});
				// #endif
				
				// #ifdef H5
				window.open(downloadUrl, '_blank');
				// #endif
				
				// #ifdef MP
				// 小程序中无法直接打开外部链接，提示用户
				uni.showModal({
					title: '下载提示',
					content: '请在浏览器中访问 map.baidu.com/mobile 下载百度地图',
					showCancel: false
				});
				// #endif
			},
			
			// 打开高德地图导航
			openAmapNavigation(platform, startLat, startLng, endLat, endLng, startName, endName) {
				// 直接执行高德地图导航，不再显示距离检查弹窗
				this.executeAmapNavigation(platform, startLat, startLng, endLat, endLng, startName, endName);
			},
			
			// 执行高德地图导航
			executeAmapNavigation(platform, startLat, startLng, endLat, endLng, startName, endName) {
				// 构建高德地图URL Scheme - 使用完整参数格式
				let amapUrl = '';
				
				if (platform === 'ios') {
					// iOS高德地图URL Scheme - 步行导航（添加sid和did参数）
					amapUrl = `iosamap://path?sourceApplication=${encodeURIComponent('智绘日照')}&sid=&slat=${startLat}&slon=${startLng}&sname=${encodeURIComponent(startName)}&did=&dlat=${endLat}&dlon=${endLng}&dname=${encodeURIComponent(endName)}&dev=0&t=2`;
				} else {
					// Android高德地图URL Scheme - 步行导航（添加sid和did参数）
					amapUrl = `androidamap://route?sourceApplication=${encodeURIComponent('智绘日照')}&sid=&slat=${startLat}&slon=${startLng}&sname=${encodeURIComponent(startName)}&did=&dlat=${endLat}&dlon=${endLng}&dname=${encodeURIComponent(endName)}&dev=0&t=2`;
				}
				
				console.log('尝试打开高德地图 - 步行导航:', amapUrl);
				
				// 尝试打开高德地图
				// #ifdef APP-PLUS
				plus.runtime.openURL(amapUrl, (res) => {
					// 打开失败，可能是没有安装高德地图
					uni.hideLoading();
					console.log('打开高德地图失败:', res);
					
					// 显示美化的下载弹窗
					const downloadUrl = platform === 'ios' ? 
						'https://apps.apple.com/cn/app/id461703208' : 
						'https://mobile.amap.com/';
					this.showDownloadPrompt('高德地图', platform, downloadUrl);
				}, (res) => {
					// 打开成功，但延迟检查是否真的进入了步行导航
					console.log('成功打开高德地图:', res);
					setTimeout(() => {
						uni.hideLoading();
						// 提供一个检查选项，以防还是跳到了驾车导航
						uni.showModal({
							title: '导航确认',
							content: '如果高德地图没有进入步行导航模式，请返回选择其他导航方式',
							confirmText: '导航正确',
							cancelText: '重新选择',
							success: (modalRes) => {
								if (modalRes.confirm) {
									uni.showToast({
										title: '步行导航已启动',
										icon: 'success',
										duration: 2000
									});
								} else {
									// 用户反馈导航模式不对，提供其他选择
									this.showNavigationOptions(platform, startLat, startLng, endLat, endLng, startName, endName);
								}
							}
						});
					}, 2000); // 给高德地图2秒启动时间
				});
				// #endif
				
				// #ifdef H5
				// H5环境下直接跳转到高德地图web版 - 步行导航
				const webUrl = `https://uri.amap.com/navigation?from=${startLng},${startLat},${encodeURIComponent(startName)}&to=${endLng},${endLat},${encodeURIComponent(endName)}&mode=walking&policy=1&src=智绘日照&coordinate=gaode&callnative=1`;
				
				try {
					window.open(webUrl, '_blank');
					uni.hideLoading();
					uni.showToast({
						title: '高德地图已启动',
						icon: 'success',
						duration: 1500
					});
				} catch (error) {
					uni.hideLoading();
					console.error('H5打开高德地图失败:', error);
					this.showDownloadPrompt('高德地图', 'h5', 'https://mobile.amap.com/');
				}
				// #endif
				
				// #ifdef MP
				// 小程序环境
				uni.hideLoading();
				this.showMiniProgramNavigation(startLat, startLng, endLat, endLng, endName);
				// #endif
			},
			
			// 显示导航选项
			showNavigationOptions(platform, startLat, startLng, endLat, endLng, startName, endName) {
				const options = [];
				
				// 添加不同的导航选项
				if (platform === 'ios' || platform === 'android') {
					options.push('重新尝试百度步行导航');
					options.push('使用百度地图（任意模式）');
					options.push('使用高德地图步行导航'); 
					options.push('使用腾讯地图导航');
					options.push('使用系统地图');
					options.push('下载百度地图');
					options.push('下载高德地图');
				} else {
					options.push('使用百度地图网页版');
					options.push('使用高德地图网页版');
					options.push('下载百度地图APP');
					options.push('下载高德地图APP');
				}
				
				uni.showActionSheet({
					title: '选择导航方式',
					itemList: options,
					success: (res) => {
						const selected = options[res.tapIndex];
						this.handleNavigationChoice(selected, platform, startLat, startLng, endLat, endLng, startName, endName);
					}
				});
			},
			
			// 处理导航选择
			handleNavigationChoice(choice, platform, startLat, startLng, endLat, endLng, startName, endName) {
				console.log('用户选择导航方式:', choice);
				
				switch (choice) {
					case '重新尝试百度步行导航':
						// 重新尝试百度地图步行导航
						this.executeBaiduNavigation(platform, startLat, startLng, endLat, endLng, startName, endName);
						break;
						
					case '使用百度地图（任意模式）':
						// 使用百度地图但不指定步行模式，让用户在app内选择
						this.openBaiduMapWithoutMode(platform, startLat, startLng, endLat, endLng, startName, endName);
						break;
						
					case '使用高德地图步行导航':
						this.executeAmapNavigation(platform, startLat, startLng, endLat, endLng, startName, endName);
						break;
						
					case '使用腾讯地图导航':
						this.openTencentMap(platform, startLat, startLng, endLat, endLng, startName, endName);
						break;
						
					case '使用系统地图':
						this.useSystemMap(startLat, startLng, endLat, endLng, endName);
						break;
						
					case '下载百度地图':
					case '下载百度地图APP':
						this.downloadBaiduMap(platform);
						break;
						
					case '下载高德地图':
					case '下载高德地图APP':
						this.downloadAmap(platform);
						break;
						
					case '使用百度地图网页版':
						this.openBaiduWeb(startLat, startLng, endLat, endLng, startName, endName);
						break;
						
					case '使用高德地图网页版':
						this.openAmapWeb(startLat, startLng, endLat, endLng, startName, endName);
						break;
				}
			},
			
			// 尝试备用的百度地图URL格式
			tryAlternativeBaiduUrl(platform, startLat, startLng, endLat, endLng, startName, endName) {
				uni.showActionSheet({
					itemList: ['使用精确坐标导航', '使用POI位置搜索', '切换高德地图导航', '选择其他导航方式'],
					success: (res) => {
						if (res.tapIndex === 0) {
							// 使用精确坐标格式
							this.tryBaiduCoordinateFormat(platform, startLat, startLng, endLat, endLng, startName, endName);
						} else if (res.tapIndex === 1) {
							// 尝试POI搜索格式
							this.tryBaiduPOIFormat(platform, startLat, startLng, endLat, endLng, startName, endName);
						} else if (res.tapIndex === 2) {
							// 切换到高德地图
							this.executeAmapNavigation(platform, startLat, startLng, endLat, endLng, startName, endName);
						} else {
							// 显示所有导航选项
							this.showNavigationOptions(platform, startLat, startLng, endLat, endLng, startName, endName);
						}
					}
				});
			},
			
			// 使用精确坐标格式的百度地图导航
			tryBaiduCoordinateFormat(platform, startLat, startLng, endLat, endLng, startName, endName) {
				let baiduUrl = '';
				
				if (platform === 'ios') {
					// 使用精确坐标，按照您提供的格式
					baiduUrl = `baidumap://map/direction?origin=${encodeURIComponent(startName)}&destination=${endLat},${endLng}&mode=walking&src=${encodeURIComponent('智绘日照')}`;
				} else {
					baiduUrl = `bdapp://map/direction?origin=${encodeURIComponent(startName)}&destination=${endLat},${endLng}&mode=walking&src=${encodeURIComponent('智绘日照')}`;
				}
				
				console.log('尝试百度地图坐标格式:', baiduUrl);
				
				// #ifdef APP-PLUS
				plus.runtime.openURL(baiduUrl, (res) => {
					console.log('百度坐标格式打开失败:', res);
					uni.showToast({
						title: '无法使用坐标格式',
						icon: 'none'
					});
				}, (res) => {
					console.log('成功打开百度地图坐标格式:', res);
					uni.showToast({
						title: '已启动精确坐标导航',
						icon: 'success',
						duration: 2000
					});
				});
				// #endif
			},
			
			// 尝试百度地图POI搜索格式
			tryBaiduPOIFormat(platform, startLat, startLng, endLat, endLng, startName, endName) {
				let baiduUrl = '';
				
				if (platform === 'ios') {
					// 尝试使用POI搜索方式
					baiduUrl = `baidumap://map/place/search?query=${encodeURIComponent(endName)}&location=${endLat},${endLng}&src=${encodeURIComponent('智绘日照')}`;
				} else {
					baiduUrl = `bdapp://map/place/search?query=${encodeURIComponent(endName)}&location=${endLat},${endLng}&src=${encodeURIComponent('智绘日照')}`;
				}
				
				console.log('尝试百度地图POI格式:', baiduUrl);
				
				// #ifdef APP-PLUS
				plus.runtime.openURL(baiduUrl, (res) => {
					console.log('百度地图POI格式打开失败:', res);
					uni.showToast({
						title: '无法使用POI格式',
						icon: 'none'
					});
				}, (res) => {
					console.log('成功打开百度地图POI:', res);
					uni.showToast({
						title: '已打开景点位置，请手动导航',
						icon: 'success',
						duration: 3000
					});
				});
				// #endif
			},
			
			// 打开百度地图但不指定模式
			openBaiduMapWithoutMode(platform, startLat, startLng, endLat, endLng, startName, endName) {
				let baiduUrl = '';
				
				if (platform === 'ios') {
					baiduUrl = `baidumap://map/direction?origin=${encodeURIComponent(startName)}&destination=${encodeURIComponent(endName)}&src=${encodeURIComponent('智绘日照')}`;
				} else {
					baiduUrl = `bdapp://map/direction?origin=${encodeURIComponent(startName)}&destination=${encodeURIComponent(endName)}&src=${encodeURIComponent('智绘日照')}`;
				}
				
				console.log('打开百度地图（任意模式）:', baiduUrl);
				
				// #ifdef APP-PLUS
				plus.runtime.openURL(baiduUrl, (res) => {
					console.log('百度地图打开失败:', res);
					this.showBaiduDownloadOrAlternative(platform, startLat, startLng, endLat, endLng, startName, endName);
				}, (res) => {
					console.log('成功打开百度地图:', res);
					uni.showToast({
						title: '请在百度地图中选择步行导航',
						icon: 'none',
						duration: 3000
					});
				});
				// #endif
			},
			
			// 尝试替代的高德地图URL格式
			tryAlternativeAmapUrl(platform, startLat, startLng, endLat, endLng, startName, endName) {
				let amapUrl = '';
				
				if (platform === 'ios') {
					// 尝试使用导航专用的URL格式
					amapUrl = `iosamap://navi?sourceApplication=${encodeURIComponent('智绘日照')}&poiname=${encodeURIComponent(endName)}&lat=${endLat}&lon=${endLng}&dev=0&style=2`;
				} else {
					// Android尝试导航模式
					amapUrl = `androidamap://navi?sourceApplication=${encodeURIComponent('智绘日照')}&poiname=${encodeURIComponent(endName)}&lat=${endLat}&lon=${endLng}&dev=0&style=2`;
				}
				
				console.log('尝试替代高德地图URL:', amapUrl);
				
				// #ifdef APP-PLUS
				plus.runtime.openURL(amapUrl, (res) => {
					console.log('替代URL打开失败:', res);
					uni.showToast({
						title: '无法启动高德导航',
						icon: 'none'
					});
				}, (res) => {
					console.log('替代URL成功打开高德地图:', res);
					uni.showToast({
						title: '高德地图已启动',
						icon: 'success',
						duration: 1500
					});
				});
				// #endif
			},
			
			// 打开高德地图但不指定模式
			openAmapWithoutMode(platform, startLat, startLng, endLat, endLng, startName, endName) {
				let amapUrl = '';
				
				if (platform === 'ios') {
					amapUrl = `iosamap://path?sourceApplication=${encodeURIComponent('智绘日照')}&sid=&slat=${startLat}&slon=${startLng}&sname=${encodeURIComponent(startName)}&did=&dlat=${endLat}&dlon=${endLng}&dname=${encodeURIComponent(endName)}&dev=0`;
				} else {
					amapUrl = `androidamap://route?sourceApplication=${encodeURIComponent('智绘日照')}&sid=&slat=${startLat}&slon=${startLng}&sname=${encodeURIComponent(startName)}&did=&dlat=${endLat}&dlon=${endLng}&dname=${encodeURIComponent(endName)}&dev=0`;
				}
				
				console.log('打开高德地图（任意模式）:', amapUrl);
				
				// #ifdef APP-PLUS
				plus.runtime.openURL(amapUrl, (res) => {
					console.log('高德地图打开失败:', res);
					this.showDownloadAmapDialog(platform);
				}, (res) => {
					console.log('成功打开高德地图:', res);
					uni.showToast({
						title: '请在高德地图中选择步行导航',
						icon: 'none',
						duration: 3000
					});
				});
				// #endif
			},
			
			// 打开百度地图步行导航（备用方法）
			openBaiduMapAlternative(platform, startLat, startLng, endLat, endLng, startName, endName) {
				let baiduUrl = '';
				
				if (platform === 'ios') {
					baiduUrl = `baidumap://map/direction?origin=${encodeURIComponent(startName)}&destination=${encodeURIComponent(endName)}&mode=walking&src=${encodeURIComponent('智绘日照')}`;
				} else {
					baiduUrl = `bdapp://map/direction?origin=${encodeURIComponent(startName)}&destination=${encodeURIComponent(endName)}&mode=walking&src=${encodeURIComponent('智绘日照')}`;
				}
				
				console.log('尝试打开百度地图:', baiduUrl);
				
				// #ifdef APP-PLUS
				plus.runtime.openURL(baiduUrl, (res) => {
					console.log('百度地图打开失败:', res);
					uni.showToast({
						title: '请安装百度地图APP',
						icon: 'none'
					});
				}, (res) => {
					console.log('成功打开百度地图:', res);
					uni.showToast({
						title: '已启动百度地图步行导航',
						icon: 'success'
					});
				});
				// #endif
			},
			
			// 打开腾讯地图导航
			openTencentMap(platform, startLat, startLng, endLat, endLng, startName, endName) {
				const tencentUrl = `qqmap://map/routeplan?type=walk&from=${encodeURIComponent(startName)}&fromcoord=${startLat},${startLng}&to=${encodeURIComponent(endName)}&tocoord=${endLat},${endLng}&referer=智绘日照`;
				
				console.log('尝试打开腾讯地图:', tencentUrl);
				
				// #ifdef APP-PLUS
				plus.runtime.openURL(tencentUrl, (res) => {
					console.log('腾讯地图打开失败:', res);
					uni.showToast({
						title: '请安装腾讯地图APP',
						icon: 'none'
					});
				}, (res) => {
					console.log('成功打开腾讯地图:', res);
					uni.showToast({
						title: '已启动腾讯地图步行导航',
						icon: 'success'
					});
				});
				// #endif
			},
			
			// 高德地图Web版
			openAmapWeb(startLat, startLng, endLat, endLng, startName, endName) {
				const webUrl = `https://uri.amap.com/navigation?from=${startLng},${startLat},${encodeURIComponent(startName)}&to=${endLng},${endLat},${encodeURIComponent(endName)}&mode=walking&policy=1&src=智绘日照&coordinate=gaode&callnative=1`;
				
				// #ifdef H5
				window.open(webUrl, '_blank');
				// #endif
				
				// #ifdef APP-PLUS
				plus.runtime.openURL(webUrl);
				// #endif
				
				uni.showToast({
					title: '已打开高德地图网页版',
					icon: 'success'
				});
			},
			
			// 百度地图Web版
			openBaiduWeb(startLat, startLng, endLat, endLng, startName, endName) {
				const webUrl = `https://api.map.baidu.com/direction?origin=${startLat},${startLng}&destination=${endLat},${endLng}&mode=walking&region=日照&output=html&src=${encodeURIComponent('智绘日照')}&origin_name=${encodeURIComponent(startName)}&destination_name=${encodeURIComponent(endName)}`;
				
				// #ifdef H5
				window.open(webUrl, '_blank');
				// #endif
				
				// #ifdef APP-PLUS
				plus.runtime.openURL(webUrl);
				// #endif
				
				uni.showToast({
					title: '已打开百度地图网页版',
					icon: 'success'
				});
			},
			
			// 显示下载高德地图对话框
			showDownloadAmapDialog(platform) {
				uni.showModal({
					title: '需要安装高德地图',
					content: '为了提供更好的导航体验，请先安装高德地图APP',
					confirmText: '去下载',
					cancelText: '取消',
					success: (res) => {
						if (res.confirm) {
							this.downloadAmap(platform);
						}
					}
				});
			},
			
			// 下载高德地图
			downloadAmap(platform) {
				let downloadUrl = '';
				
				if (platform === 'ios') {
					// iOS App Store
					downloadUrl = 'https://apps.apple.com/cn/app/id461703208';
				} else if (platform === 'android') {
					// Android应用商店 - 优先使用高德官网
					downloadUrl = 'https://mobile.amap.com/';
				} else {
					// H5或其他平台
					downloadUrl = 'https://mobile.amap.com/';
				}
				
				console.log('跳转到下载页面:', downloadUrl);
				
				// #ifdef APP-PLUS
				plus.runtime.openURL(downloadUrl, (error) => {
					console.error('打开下载页面失败:', error);
					uni.showToast({
						title: '无法打开下载页面',
						icon: 'none'
					});
				});
				// #endif
				
				// #ifdef H5
				window.open(downloadUrl, '_blank');
				// #endif
				
				// #ifdef MP
				// 小程序中无法直接打开外部链接，提示用户
				uni.showModal({
					title: '下载提示',
					content: '请在浏览器中访问 mobile.amap.com 下载高德地图',
					showCancel: false
				});
				// #endif
			},
			
			// 小程序导航方案
			showMiniProgramNavigation(startLat, startLng, endLat, endLng, endName) {
				uni.showActionSheet({
					itemList: ['使用高德地图导航', '使用腾讯地图导航', '使用系统地图'],
					success: (res) => {
						if (res.tapIndex === 0) {
							// 高德地图小程序
							uni.navigateToMiniProgram({
								appId: '1236368346', // 高德地图小程序AppID
								path: `pages/index/index?action=nav&from=${startLng},${startLat}&to=${endLng},${endLat}&name=${encodeURIComponent(endName)}&type=walk`,
								success: () => {
									console.log('成功打开高德地图小程序');
								},
								fail: (err) => {
									console.error('打开高德地图小程序失败:', err);
									this.useSystemMap(startLat, startLng, endLat, endLng, endName);
								}
							});
						} else if (res.tapIndex === 1) {
							// 腾讯地图小程序
							uni.navigateToMiniProgram({
								appId: 'wx6b6413a39180b44c', // 腾讯地图小程序AppID
								path: `index?type=route&from=${startLat},${startLng}&to=${endLat},${endLng}&referer=智绘日照`,
								success: () => {
									console.log('成功打开腾讯地图小程序');
								},
								fail: (err) => {
									console.error('打开腾讯地图小程序失败:', err);
									this.useSystemMap(startLat, startLng, endLat, endLng, endName);
								}
							});
						} else {
							// 使用系统地图
							this.useSystemMap(startLat, startLng, endLat, endLng, endName);
						}
					}
				});
			},
			
			// 使用系统地图
			useSystemMap(startLat, startLng, endLat, endLng, endName) {
				uni.openLocation({
					latitude: endLat,
					longitude: endLng,
					name: endName,
					address: `目标位置: ${endName}`,
					scale: 18,
					success: () => {
						console.log('成功打开系统地图');
					},
					fail: (err) => {
						console.error('打开系统地图失败:', err);
						uni.showToast({
							title: '无法打开地图导航',
							icon: 'none'
						});
					}
				});
			},
			
			// 查看景点详情
			viewSpotDetail(spot) {
				uni.navigateTo({
					url: `/pages/guide/detail?id=${spot.id}`
				});
			},
			
			// 获取图片URL
			getImageUrl(imageUrl) {
				return imageCache.getImageUrl(imageUrl, this.baseURL);
			},
			
			// 开启位置更新定时器
			startLocationTimer() {
				// 清除可能存在的旧定时器
				this.clearLocationTimer();
				
				// 每2分钟更新一次位置
				this.locationTimer = setInterval(() => {
					console.log('定时更新位置...');
					this.silentUpdateLocation();
				}, 2 * 60 * 1000);
			},
			
			// 清除定位定时器
			clearLocationTimer() {
				if (this.locationTimer) {
					clearInterval(this.locationTimer);
					this.locationTimer = null;
				}
			},
			
			// 静默更新位置（不显示加载状态）
			silentUpdateLocation(forceUpdate = false) {
				// 首先尝试带地理编码的定位
				uni.getLocation({
					type: 'gcj02',
					geocode: true,
					success: (res) => {
						console.log('后台更新位置成功（带地理编码）', res);
						this.handleSilentLocationSuccess(res, forceUpdate);
					},
					fail: (err) => {
						console.error('后台更新位置失败（带地理编码）:', err);
						// 尝试不带地理编码的定位
						this.silentUpdateLocationWithoutGeocode(forceUpdate);
					}
				});
			},
			
			// 静默更新位置（不带地理编码）
			silentUpdateLocationWithoutGeocode(forceUpdate = false) {
				console.log('后台尝试不带地理编码的位置更新');
				uni.getLocation({
					type: 'gcj02',
					success: (res) => {
						console.log('后台更新位置成功（不带地理编码）', res);
						res.isWithoutGeocode = true;
						this.handleSilentLocationSuccess(res, forceUpdate);
					},
					fail: (err) => {
						console.error('后台更新位置失败（不带地理编码）:', err);
					}
				});
			},
			
			// 处理静默位置更新成功
			handleSilentLocationSuccess(res, forceUpdate) {
				// 计算新旧位置距离
				const oldLat = this.userLocation.latitude;
				const oldLng = this.userLocation.longitude;
				const newLat = res.latitude;
				const newLng = res.longitude;
				
				// 更新位置
				this.userLocation.latitude = newLat;
				this.userLocation.longitude = newLng;
				
				// 更新位置文本
				this.updateLocationText(res);
				
				// 如果位置变化较大或强制更新，更新景点列表
				const distance = this.calculateDistance(oldLat, oldLng, newLat, newLng);
				if (distance > 0.2 || forceUpdate) { // 移动超过200米更新列表
					console.log('位置变化较大，重新加载数据');
					this.loadSpots();
				}
			},
			
			/**
			 * 计算两点间球面距离 - 使用Haversine公式
			 * @param {Number} lat1 - 起点纬度
			 * @param {Number} lng1 - 起点经度
			 * @param {Number} lat2 - 终点纬度（景点位置，来自buildings表）
			 * @param {Number} lng2 - 终点经度（景点位置，来自buildings表）
			 * @returns {Number} - 两点间距离，单位为公里
			 */
			calculateDistance(lat1, lng1, lat2, lng2) {
				// 检查输入有效性
				if (!lat1 || !lng1 || !lat2 || !lng2 || 
					isNaN(lat1) || isNaN(lng1) || isNaN(lat2) || isNaN(lng2)) {
					return 0;
				}
				
				// 转换为数字类型确保计算准确
				lat1 = Number(lat1);
				lng1 = Number(lng1);
				lat2 = Number(lat2);
				lng2 = Number(lng2);
				
				// 避免相同或极近的点
				if (Math.abs(lat1 - lat2) < 0.0000001 && Math.abs(lng1 - lng2) < 0.0000001) {
					return 0;
				}
				
				// 使用Haversine公式计算球面距离
				const R = 6371; // 地球半径，单位km
				const dLat = this.deg2rad(lat2 - lat1);
				const dLng = this.deg2rad(lng2 - lng1);
				const a = 
					Math.sin(dLat/2) * Math.sin(dLat/2) +
					Math.cos(this.deg2rad(lat1)) * Math.cos(this.deg2rad(lat2)) * 
					Math.sin(dLng/2) * Math.sin(dLng/2); 
				const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a)); 
				
				// 返回距离（公里）并保留两位小数的精度
				return parseFloat((R * c).toFixed(2)); 
			},
			
			// 角度转弧度
			deg2rad(deg) {
				return deg * (Math.PI/180);
			},
			
			// 切换调试模式
			toggleDebugMode() {
				this.isDebugMode = !this.isDebugMode;
				if (this.isDebugMode) {
					uni.showToast({
						title: '已开启调试模式',
						icon: 'none'
					});
					
					// 输出调试信息
					console.log('=== 调试信息 ===');
					console.log(`用户位置: (${this.userLocation.latitude}, ${this.userLocation.longitude})`);
					console.log(`定位模式: ${this.highPrecisionLocation ? '高精度' : '普通'}`);
					console.log(`距离调整因子: ${this.distanceAdjustmentFactor}`);
					console.log('景点列表:');
					this.spots.forEach(spot => {
						console.log(`${spot.name}: 原始距离=${spot.rawDistance}km, 调整后=${spot.distance}km, 坐标=(${spot.latitude}, ${spot.longitude})`);
					});
				} else {
					uni.showToast({
						title: '已关闭调试模式',
						icon: 'none'
					});
				}
				
				// 更新位置文本，添加或移除精度信息
				if (this.hasLocation) {
					// 重新加载位置信息以更新显示
					this.silentUpdateLocation(true); // 传入true表示强制更新
				}
			},
			
			// 标题点击处理 - 连续点击5次激活调试模式
			titleClickHandler() {
				// 清除可能存在的定时器
				if (this.titleClickTimer) {
					clearTimeout(this.titleClickTimer);
				}
				
				// 增加点击计数
				this.titleClickCount++;
				
				// 如果点击次数达到5次，激活调试模式
				if (this.titleClickCount >= 5) {
					this.titleClickCount = 0;
					this.toggleDebugMode();
					return;
				}
				
				// 设置3秒内未继续点击则重置计数
				this.titleClickTimer = setTimeout(() => {
					this.titleClickCount = 0;
				}, 3000);
			},
			
			// 处理页面触摸事件
			handlePageTouch() {
				// 如果底部提示可见，则开始淡出动画
				if (this.showBottomTip && this.bottomTipOpacity === 1) {
					// 清除可能存在的定时器
					if (this.bottomTipTimer) {
						clearInterval(this.bottomTipTimer);
					}
					
					// 创建淡出动画
					let opacity = 1;
					this.bottomTipTimer = setInterval(() => {
						opacity -= 0.05;
						if (opacity <= 0) {
							this.showBottomTip = false;
							clearInterval(this.bottomTipTimer);
							this.bottomTipTimer = null;
						}
						this.bottomTipOpacity = opacity;
					}, 50); // 每50ms减少透明度，共需1秒完成淡出
				}
			},
			
			// 展开查看全图
			expandMap() {
				// 使用uni.previewImage预览地图
				uni.previewImage({
					current: '/static/map/map-3.jpeg',
					urls: ['/static/map/map-3.jpeg'],
					showmenu: true,
					success: () => {
						console.log('全图查看成功');
					},
					fail: (err) => {
						console.error('全图查看失败:', err);
						uni.showToast({
							title: '查看全图失败',
							icon: 'none'
						});
					}
				});
			},

			// 打开AI智能助手
			openAIAssistant() {
				console.log('打开AI智能助手');
				
				// 显示震动反馈
				uni.vibrateShort({
					type: 'medium'
				});
				
				// 重置加载状态并显示AI助手模态框
				this.aiWebviewLoading = true;
				this.showAIModal = true;
			},

			// 关闭AI助手模态框
			closeAIModal() {
				this.showAIModal = false;
			},

			// webview返回操作
			goBackInWebview() {
				console.log('webview返回操作');
				
				// 显示震动反馈
				uni.vibrateShort({
					type: 'light'
				});
				
				// 提供用户选择：返回主页或刷新AI助手
				uni.showActionSheet({
					itemList: ['返回AR导航', '刷新AI助手'],
					success: (res) => {
						if (res.tapIndex === 0) {
							// 返回AR导航页 - 关闭模态框
							this.closeAIModal();
				uni.showToast({
								title: '已返回AR导航',
								icon: 'success',
								duration: 1500
							});
						} else if (res.tapIndex === 1) {
							// 刷新AI助手 - 重新加载webview
							this.refreshAIAssistant();
						}
					},
					fail: () => {
						// 用户取消操作
						console.log('用户取消返回操作');
					}
				});
			},

			// 刷新AI助手
			refreshAIAssistant() {
				console.log('刷新AI助手');
				
				// 显示加载状态
				this.aiWebviewLoading = true;
				
				// 临时隐藏webview并重新显示以实现刷新效果
				const currentUrl = this.aiAssistantUrl;
				this.aiAssistantUrl = '';
				
				this.$nextTick(() => {
					this.aiAssistantUrl = currentUrl;
					uni.showToast({
						title: 'AI助手已刷新',
						icon: 'success',
						duration: 1500
					});
				});
			},

			// webview加载完成
			onWebviewLoad() {
				console.log('AI助手webview加载完成');
				this.aiWebviewLoading = false;
			},

			// webview加载错误
			onWebviewError(e) {
				console.error('AI助手webview加载错误:', e);
				this.aiWebviewLoading = false;
				
				uni.showToast({
					title: 'AI助手加载失败',
					icon: 'error',
					duration: 2000
				});
			}
		}
	}
</script>

<style scoped lang="scss">
	.ar-nav-container {
		background-color: #F9FCFF; // 更改为设计方案中的卡片背景色，更符合海洋主题
		min-height: 100vh;
		position: relative;
		overflow: hidden;

		.backdrop {
			background: linear-gradient(135deg,
					#1E88E5 0%, // 主色调
					#3498DB 25%,
					#4CA8DE 50%,
					#5DADE2 75%,
					#7FB3D5 100%); // 更改为蓝色系渐变，符合海洋主题
			width: 100%;
			height: 500rpx; // 保持背景高度
			border-bottom-left-radius: 80rpx;
			border-bottom-right-radius: 80rpx;
			position: relative;
			overflow: hidden;
			box-shadow: 0 12rpx 40rpx rgba(30, 136, 229, 0.3); // 调整阴影颜色

			// 顶部装饰图案
			&::before {
				content: '';
				position: absolute;
				top: 0;
				left: 0;
				right: 0;
				height: 160rpx;
				background: linear-gradient(to bottom,
						rgba(255, 255, 255, 0.2) 0%,
						rgba(255, 255, 255, 0.1) 50%,
						transparent 100%);
				backdrop-filter: blur(8rpx);
			}

			// 光晕效果增强
			&::after {
				content: '';
				position: absolute;
				top: -50%;
				left: -50%;
				right: -50%;
				bottom: -50%;
				background: radial-gradient(circle at center,
						rgba(255, 255, 255, 0.35) 0%, // 增加中心透明度，颜色更深
						rgba(255, 255, 255, 0.22) 25%, // 增加中间层透明度
						rgba(255, 255, 255, 0.08) 40%, // 添加过渡层
						transparent 60%); // 调整透明渐变范围
				animation: rotateGradientReverse 20s linear infinite reverse; // 反向旋转，速度稍慢
			}

			.overlay {
				position: absolute;
				top: 0;
				left: 0;
				right: 0;
				bottom: 0;
				overflow: hidden;

				// 第一层装饰：波浪纹增强
				&::before {
					content: '';
					position: absolute;
					top: 0;
					right: -100%; // 从右侧开始，反方向移动
					width: 200%;
					height: 200%;
					background: repeating-linear-gradient(-45deg, // 反向角度
							rgba(255, 255, 255, 0.18) 0%, // 增加透明度，颜色更深
							rgba(255, 255, 255, 0.18) 1px,
							transparent 1px,
							transparent 12px);
					animation: moveWaveReverse 22s linear infinite; // 使用反向动画
				}

				// 第二层装饰：点状纹理增强
				&::after {
					content: '';
					position: absolute;
					top: 0;
					left: 0;
					right: 0;
					bottom: 0;
					background-image: radial-gradient(rgba(255, 255, 255, 0.25) 1px, // 增加透明度，颜色更深
							transparent 1px);
					background-size: 28rpx 28rpx;
					animation: twinkleReverse 6s ease-in-out infinite; // 使用反向闪烁动画
				}
			}

			.welcome-text {
				position: absolute;
				top: 140rpx; // 将标题区域进一步下移
				left: 50rpx;
				z-index: 2;

				.main-text {
					font-size: 64rpx;
					color: #ffffff;
					font-weight: 600;
					text-shadow: 0 8rpx 16rpx rgba(0, 0, 0, 0.4);
					display: block;
					margin-bottom: 25rpx;
					letter-spacing: 8rpx;
					position: relative;
					animation: fadeInUp 0.9s ease-out;

					&::after {
						content: '';
						position: absolute;
						bottom: -12rpx;
						left: 0;
						width: 180rpx;
						height: 6rpx;
						background: linear-gradient(to right,
								#FFA000, // 辅助色，金黄色，代表日照阳光
								rgba(255, 255, 255, 0));
						border-radius: 6rpx;
					}
				}

				.sub-text {
					font-size: 32rpx;
					color: rgba(255, 255, 255, 0.95);
					text-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.3);
					letter-spacing: 6rpx;
					position: relative;
					padding-left: 32rpx;
					animation: fadeInUp 0.9s ease-out 0.25s both;

					&::before {
						content: '';
						position: absolute;
						top: 50%;
						left: 0;
						width: 10rpx;
						height: 10rpx;
						background: #FFA000; // 改为辅助色的金黄色点
						border-radius: 50%;
						opacity: 0.9;
						transform: translateY(-50%);
						box-shadow: 0 0 12rpx rgba(255, 160, 0, 0.8); // 黄色光晕
					}
				}
			}

			// 中国风装饰元素增强
			.chinese-decoration {
				position: absolute;
				width: 100%;
				height: 100%;
				pointer-events: none;

				.cloud-1,
				.cloud-2 {
					position: absolute;
					width: 240rpx;
					height: 90rpx;
					border-radius: 50px;
					background: rgba(255, 255, 255, 0.22); // 增加透明度，颜色更深
					backdrop-filter: blur(6rpx); // 增加模糊效果
					box-shadow: 0 4rpx 16rpx rgba(255, 255, 255, 0.1); // 添加发光效果
				}

				.cloud-1 {
					top: 60rpx;
					right: 80rpx;
					animation: floatCloud 15s ease-in-out infinite;

					&::before,
					&::after {
						content: '';
						position: absolute;
						border-radius: 50%;
						background: rgba(255, 255, 255, 0.22); // 与主体云朵保持一致的深色
						backdrop-filter: blur(6rpx); // 增加模糊效果
						box-shadow: 0 2rpx 8rpx rgba(255, 255, 255, 0.08); // 添加微弱发光
					}

					&::before {
						width: 110rpx;
						height: 110rpx;
						top: -45rpx;
						left: 20rpx;
					}

					&::after {
						width: 90rpx;
						height: 90rpx;
						top: -35rpx;
						right: 40rpx;
					}
				}

				.cloud-2 {
					top: 180rpx;
					left: -30rpx;
					width: 200rpx;
					height: 70rpx;
					animation: floatCloud 18s ease-in-out 2s infinite reverse;

					&::before,
					&::after {
						content: '';
						position: absolute;
						border-radius: 50%;
						background: rgba(255, 255, 255, 0.22); // 与主体云朵保持一致的深色
						backdrop-filter: blur(6rpx); // 增加模糊效果
						box-shadow: 0 2rpx 8rpx rgba(255, 255, 255, 0.08); // 添加微弱发光
					}

					&::before {
						width: 90rpx;
						height: 90rpx;
						top: -35rpx;
						left: 10rpx;
					}

					&::after {
						width: 70rpx;
						height: 70rpx;
						top: -25rpx;
						right: 30rpx;
					}
				}

				.mountain-1,
				.mountain-2 {
					position: absolute;
					bottom: 0;
					width: 0;
					height: 0;
					border-style: solid;
				}

				.mountain-1 {
					right: 150rpx;
					border-width: 0 180rpx 140rpx 180rpx;
					border-color: transparent transparent rgba(255, 255, 255, 0.12) transparent; // 增加透明度
				}

				.mountain-2 {
					right: -30rpx;
					border-width: 0 140rpx 200rpx 140rpx;
					border-color: transparent transparent rgba(255, 255, 255, 0.09) transparent; // 增加透明度
				}
			}
		}

		/* 位置信息区域 */
		.location-section {
			margin: -150rpx 30rpx 30rpx;
			z-index: 10;
			position: relative;

			.location-info {
				background-color: rgba(255, 255, 255, 0.98);
				box-shadow: 0 16rpx 40rpx rgba(30, 136, 229, 0.15);
				border-radius: 24rpx;
				padding: 24rpx 30rpx;
				transition: all 0.3s ease;
				border: 1px solid rgba(30, 136, 229, 0.04);
				
				.location-indicator {
					display: flex;
					align-items: center;
					
					text {
						margin-left: 12rpx;
						font-size: 28rpx;
						color: #666;
					}
				}
			}
			
			.location-permission-prompt {
				background-color: rgba(255, 255, 255, 0.98);
				box-shadow: 0 16rpx 40rpx rgba(255, 109, 0, 0.15);
				border-radius: 24rpx;
				padding: 40rpx 30rpx;
				border: 1px solid rgba(255, 109, 0, 0.2);
				
				.prompt-content {
					display: flex;
					flex-direction: column;
					align-items: center;
					
					.prompt-header {
						display: flex;
						flex-direction: column;
						align-items: center;
						margin-bottom: 20rpx;
						
						.prompt-title {
							font-size: 32rpx;
							font-weight: 600;
							color: #333;
							margin-top: 16rpx;
						}
					}
					
					.prompt-desc {
						color: #666;
						font-size: 28rpx;
						text-align: center;
						line-height: 1.5;
						margin-bottom: 30rpx;
					}
					
					.prompt-buttons {
						display: flex;
						gap: 20rpx;
						width: 100%;
						
						.retry-btn {
							flex: 1;
							background: #fff;
							color: #FF6D00;
							font-size: 28rpx;
							padding: 16rpx 24rpx;
							border-radius: 40rpx;
							border: 1px solid #FF6D00;
							transition: all 0.3s ease;
							
							&:active {
								background: rgba(255, 109, 0, 0.05);
								transform: scale(0.95);
							}
						}
						
						.settings-btn {
							flex: 1;
							background: linear-gradient(to right, #FF6D00, #FF8F00);
							color: #fff;
							font-size: 28rpx;
							padding: 16rpx 24rpx;
							border-radius: 40rpx;
							border: none;
							box-shadow: 0 8rpx 20rpx rgba(255, 109, 0, 0.3);
							transition: all 0.3s ease;
							
							&:active {
								transform: scale(0.95);
							}
						}
					}
				}
			}
			
			.location-alert {
				background-color: rgba(255, 255, 255, 0.98);
				box-shadow: 0 16rpx 40rpx rgba(255, 160, 0, 0.15);
				border-radius: 24rpx;
				padding: 30rpx;
				border: 1px solid rgba(255, 160, 0, 0.2);
				
				.alert-content {
					display: flex;
					flex-direction: column;
					align-items: center;
					
					text {
						color: #666;
						font-size: 28rpx;
						margin: 16rpx 0;
						text-align: center;
					}
					
					.enable-location-btn {
						margin-top: 20rpx;
						background: linear-gradient(to right, #FFA000, #FF8F00);
						color: #fff;
						font-size: 28rpx;
						padding: 16rpx 40rpx;
						border-radius: 40rpx;
						border: none;
						box-shadow: 0 8rpx 20rpx rgba(255, 160, 0, 0.3);
						transition: all 0.3s ease;
						
						&:active {
							transform: scale(0.95);
						}
					}
				}
			}
			
			.location-loading {
				background-color: rgba(255, 255, 255, 0.98);
				box-shadow: 0 16rpx 40rpx rgba(30, 136, 229, 0.15);
				border-radius: 24rpx;
				padding: 30rpx;
				display: flex;
				flex-direction: column;
				align-items: center;
				border: 1px solid rgba(30, 136, 229, 0.04);
				
				.loading-spinner {
					width: 60rpx;
					height: 60rpx;
					border: 4rpx solid rgba(30, 136, 229, 0.2);
					border-top-color: rgba(30, 136, 229, 0.8);
					border-radius: 50%;
					animation: spin 1s linear infinite;
					margin-bottom: 20rpx;
				}
				
				text {
					font-size: 28rpx;
					color: #666;
				}
			}
		}
		
		/* 手绘地图区域 */
		.map-section {
			margin: 30rpx;
			
			.map-container {
				position: relative;
				width: auto;
				height: 0;
				padding-bottom: 75%; /* 使容器成为4:3的比例 */
				background-color: rgba(255, 255, 255, 0.98);
				box-shadow: 0 20rpx 50rpx rgba(30, 136, 229, 0.1);
				border-radius: 24rpx;
				overflow: hidden;
				border: 1px solid rgba(30, 136, 229, 0.04);
				transition: all 0.3s ease;
				
				&:active {
					transform: scale(0.98);
					box-shadow: 0 10rpx 30rpx rgba(30, 136, 229, 0.08);
				}
				
				.map-image {
					position: absolute;
					top: 0;
					left: 0;
					width: 100%;
					height: 100%;
					object-fit: cover;
				}
				
				.expand-button {
					position: absolute;
					top: 50%;
					left: 50%;
					transform: translate(-50%, -50%);
					background: rgba(0, 0, 0, 0.6); // 改为灰黑色半透明背景
					padding: 16rpx 24rpx;
					border-radius: 50rpx;
					display: flex;
					flex-direction: column;
					align-items: center;
					justify-content: center;
					box-shadow: 0 8rpx 20rpx rgba(0, 0, 0, 0.25); // 调整阴影颜色
					backdrop-filter: blur(10rpx);
					transition: all 0.3s ease; // 添加过渡效果
					
					&:active {
						background: rgba(0, 0, 0, 0.8); // 点击时背景更深
						transform: translate(-50%, -50%) scale(0.95); // 点击缩放效果
					}
					
					text {
						color: #fff;
						font-size: 26rpx;
						margin-top: 8rpx;
						font-weight: 500;
					}
				}
			}
		}
		
		/* 景点列表区域 */
		.spots-section {
			margin: 30rpx 30rpx 120rpx;
			background-color: rgba(255, 255, 255, 0.98);
			border-radius: 24rpx;
			padding: 30rpx;
			box-shadow: 0 20rpx 50rpx rgba(30, 136, 229, 0.1);
			border: 1px solid rgba(30, 136, 229, 0.04);
			position: relative;
			
			// 中国风装饰图案增强
			&::before {
				content: '';
				position: absolute;
				top: 0;
				left: 0;
				right: 0;
				height: 70rpx;
				background: linear-gradient(to bottom,
						rgba(30, 136, 229, 0.08), // 使用主色调
						transparent);
				border-top-left-radius: 24rpx;
				border-top-right-radius: 24rpx;
				z-index: -1;
			}

			// 添加底部装饰
			&::after {
				content: '';
				position: absolute;
				bottom: 0;
				left: 20%;
				right: 20%;
				height: 2rpx;
				background: linear-gradient(to right,
						transparent,
						rgba(30, 136, 229, 0.2), // 使用主色调
						transparent);
			}
			
			.title {
				display: flex;
				justify-content: space-between;
				align-items: center;
				margin-bottom: 30rpx;
				padding: 0 10rpx;
				
				.left {
					font-size: 42rpx;
					font-weight: 600;
					color: #333;
					display: flex;
					align-items: center;
					text-shadow: 0 4rpx 8rpx rgba(0, 0, 0, 0.1);
					
					.icon {
						margin-right: 12rpx;
						font-size: 46rpx;
					}
				}
				
				.right {
					display: flex;
					align-items: center;
					font-size: 28rpx;
					color: #fff;
					padding: 14rpx 24rpx;
					border-radius: 30rpx;
					background: linear-gradient(to right, rgba(30, 136, 229, 0.8), rgba(0, 172, 193, 0.8));
					box-shadow: 0 6rpx 16rpx rgba(30, 136, 229, 0.2);
					transition: all 0.3s ease;
					
					text {
						margin-right: 8rpx;
					}
					
					&:active {
						background: linear-gradient(to right, rgba(30, 136, 229, 0.9), rgba(0, 172, 193, 0.9));
						transform: scale(0.95);
						box-shadow: 0 4rpx 12rpx rgba(30, 136, 229, 0.15);
					}
				}
			}
			
			/* 加载状态 */
			.loading-container {
				display: flex;
				justify-content: center;
				align-items: center;
				margin: 60rpx 0;
				
				.loading-spinner {
					width: 50rpx;
					height: 50rpx;
					border: 4rpx solid rgba(30, 136, 229, 0.2);
					border-top-color: rgba(30, 136, 229, 0.8);
					border-radius: 50%;
					animation: spin 1.2s linear infinite;
				}
				
				.loading-text {
					margin-left: 20rpx;
					font-size: 30rpx;
					color: #666;
				}
			}
			
			/* 景点列表 */
			.spot-list {
				.spot-item {
					display: flex;
					background-color: #fff;
					border-radius: 24rpx;
					padding: 26rpx;
					margin-bottom: 35rpx;
					position: relative;
					box-shadow: 0 10rpx 30rpx rgba(30, 136, 229, 0.08);
					overflow: hidden;
					border: 1px solid rgba(30, 136, 229, 0.04);
					transition: all 0.3s ease;
					
					.left {
						position: relative;
						width: 240rpx;
						height: 180rpx;
						border-radius: 20rpx;
						overflow: hidden;
						background: linear-gradient(135deg, #f5f5f5, #e0e0e0);

						&::before {
							content: '';
							position: absolute;
							top: 0;
							left: 0;
							right: 0;
							bottom: 0;
							background: linear-gradient(180deg, rgba(0, 0, 0, 0) 60%, rgba(0, 0, 0, 0.3) 100%);
							z-index: 1;
						}
						
						image {
							width: 100%;
							height: 100%;
							transition: transform 0.5s ease;
						}
						
						.distance-tag {
							position: absolute;
							top: 12rpx;
							right: 12rpx;
							background: linear-gradient(135deg, #1E88E5, #00ACC1);
							color: #fff;
							font-size: 22rpx;
							padding: 8rpx 16rpx;
							border-radius: 20rpx;
							display: flex;
							align-items: center;
							font-weight: 500;
							box-shadow: 0 6rpx 12rpx rgba(30, 136, 229, 0.35);
							z-index: 2;
							
							text {
								margin-left: 6rpx;
							}
						}
					}
					
					.right {
						flex: 1;
						padding-left: 26rpx;
						position: relative;
						height: 180rpx;
						display: flex;
						flex-direction: column;
						
						.title-row {
							.title {
								font-size: 36rpx;
								font-weight: 600;
								color: #333;
								margin-bottom: 10rpx;
								display: -webkit-box;
								-webkit-box-orient: vertical;
								-webkit-line-clamp: 2;
								line-clamp: 2; // 标准属性
								overflow: hidden;
							}
						}
						
						.action-row {
							display: flex;
							align-items: center;
							justify-content: flex-end;
							margin-top: auto;
							margin-bottom: 6rpx;
							gap: 12rpx;
							
							.detail-btn {
								display: flex;
								align-items: center;
								justify-content: center;
								height: 70rpx;
								padding: 0 24rpx;
								background: #ffffff;
								color: #1E88E5;
								font-size: 24rpx;
								font-weight: 500;
								border-radius: 35rpx;
								border: 1px solid #DDDDDD;
								transition: all 0.2s ease;
								min-width: 80rpx;
								
								uni-icons {
									margin-right: 4rpx;
									font-size: 16rpx;
								}
								
								&:active {
									background: #F8FAFE;
									transform: scale(0.96);
								}
							}
							
							.ar-nav-btn {
								display: flex;
								align-items: center;
								justify-content: center;
								height: 70rpx;
								padding: 0 24rpx;
								background: linear-gradient(135deg, #1E88E5 0%, #42A5F5 100%);
								color: #ffffff;
								font-size: 24rpx;
								font-weight: 600;
								border-radius: 35rpx;
								border: none;
								box-shadow: 0 2rpx 8rpx rgba(30, 136, 229, 0.25);
								transition: all 0.2s ease;
								min-width: 100rpx;
								
								uni-icons {
									margin-right: 4rpx;
									font-size: 16rpx;
								}
								
								&:active {
									background: linear-gradient(135deg, #1565C0 0%, #1E88E5 100%);
									transform: scale(0.96);
									box-shadow: 0 1rpx 4rpx rgba(30, 136, 229, 0.3);
								}
							}
						}
					}
					

				}
			}
			
			/* 无数据提示 */
			.empty-tip {
				margin-top: 80rpx;
				display: flex;
				flex-direction: column;
				align-items: center;
				
				text {
					font-size: 30rpx;
					color: #999;
					margin: 30rpx 0;
				}
				
				.refresh-btn {
					background: linear-gradient(to right, #1E88E5, #00ACC1);
					color: #fff;
					font-size: 28rpx;
					padding: 16rpx 40rpx;
					border-radius: 40rpx;
					border: none;
					box-shadow: 0 8rpx 20rpx rgba(30, 136, 229, 0.3);
					transition: all 0.3s ease;
					
					&:active {
						transform: scale(0.95);
					}
				}
			}
		}
		
		/* 底部提示 */
		.bottom-tip {
			position: fixed;
			bottom: 80rpx;
			left: 50%;
			transform: translateX(-50%);
			background: rgba(0, 172, 193, 0.9);
			padding: 16rpx 30rpx;
			border-radius: 50rpx;
			box-shadow: 0 8rpx 24rpx rgba(0, 172, 193, 0.4);
			transition: opacity 0.3s ease;
			z-index: 100;
			backdrop-filter: blur(10rpx);
			
			text {
				font-size: 26rpx;
				color: #FFFFFF;
				font-weight: 500;
				text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
			}
		}
		
		// AI助手悬浮球样式
		.floating-ai-assistant {
			position: fixed;
			right: 45rpx;
			bottom: 20rpx; // 更接近tabbar，约在tabbar高度100rpx + 10rpx间距
			z-index: 1000;
			display: flex;
			flex-direction: column;
			align-items: center;
			
			.floating-button {
				position: relative;
				width: 70rpx; // 缩小尺寸，接近图片大小
				height: 70rpx;
				background: linear-gradient(135deg, rgba(0, 172, 193, 0.95), rgba(30, 136, 229, 0.95)); // 使用设计方案中的强调色
				border-radius: 50%;
				display: flex;
				align-items: center;
				justify-content: center;
				box-shadow: 0 8rpx 24rpx rgba(0, 172, 193, 0.35); // 调整阴影大小
				transition: all 0.3s ease;
				overflow: hidden;
				backdrop-filter: blur(10rpx);
				border: 2px solid rgba(255, 255, 255, 0.2);
				
				// 背景光效
				&::before {
					content: '';
					position: absolute;
					top: 0;
					left: 0;
					right: 0;
					bottom: 0;
					background: radial-gradient(circle at center, rgba(255, 255, 255, 0.3) 0%, transparent 70%);
					border-radius: 50%;
					opacity: 0;
					transform: scale(0.8);
					transition: all 0.3s ease;
				}
				
				.ai-avatar {
					width: 70rpx;
					height: 70rpx;
					border-radius: 50%;
					z-index: 2;
					transition: transform 0.3s ease;
				}
				
				&:active {
					transform: scale(0.9);
					box-shadow: 0 4rpx 16rpx rgba(0, 172, 193, 0.3);
					
					&::before {
						opacity: 1;
						transform: scale(1);
					}
					
					.ai-avatar {
						transform: scale(1.1);
					}
				}
			}
			
			.floating-hint {
				margin-top: 8rpx; // 减少间距
				font-size: 20rpx; // 略微缩小字体
				color: rgba(0, 172, 193, 0.8);
				background: rgba(255, 255, 255, 0.9);
				padding: 4rpx 8rpx; // 减少内边距
				border-radius: 10rpx;
				box-shadow: 0 2rpx 8rpx rgba(0, 0, 0, 0.1);
				font-weight: 500;
				opacity: 1; // 常显状态
				transform: scale(1); // 正常大小
			}
		}

		/* 底部装饰 */
		.bottom-decor {
			position: fixed;
			bottom: 0;
			left: 0;
			right: 0;
			height: 160rpx;
			background: linear-gradient(to top, rgba(249, 252, 255, 1), rgba(249, 252, 255, 0));
			pointer-events: none;
		}

		// AI助手模态框样式
		.ai-modal {
			position: fixed;
			top: 0;
			left: 0;
			right: 0;
			bottom: 0;
			background-color: rgba(0, 0, 0, 0.5);
			z-index: 9999;
			display: flex;
			align-items: center;
			justify-content: center;
			backdrop-filter: blur(8rpx);
			
			.ai-modal-content {
				width: 92%;
				height: 85%;
				background-color: #ffffff;
				border-radius: 24rpx;
				overflow: hidden;
				box-shadow: 0 20rpx 60rpx rgba(0, 0, 0, 0.3);
				display: flex;
				flex-direction: column;
				animation: modalSlideIn 0.3s ease-out;
				
				.ai-modal-header {
					display: flex;
					align-items: center;
					justify-content: space-between;
					padding: 30rpx 40rpx;
					background: linear-gradient(135deg, #1E88E5, #00ACC1);
					color: #ffffff;
					box-shadow: 0 4rpx 8rpx rgba(0, 0, 0, 0.1);
					
					.ai-modal-left {
						display: flex;
						align-items: center;
						flex: 1;
						
						.ai-modal-back {
							width: 50rpx;
							height: 50rpx;
							background-color: rgba(255, 255, 255, 0.15);
							border-radius: 50%;
							display: flex;
							align-items: center;
							justify-content: center;
							margin-right: 24rpx;
							transition: all 0.3s ease;
							border: 1px solid rgba(255, 255, 255, 0.2);
							
							&:active {
								background-color: rgba(255, 255, 255, 0.25);
								transform: scale(0.9);
							}
						}
						
						.ai-modal-title {
							font-size: 36rpx;
							font-weight: 600;
							text-shadow: 0 2rpx 4rpx rgba(0, 0, 0, 0.2);
						}
					}
					
					.ai-modal-close {
						width: 60rpx;
						height: 60rpx;
						background-color: rgba(255, 255, 255, 0.15);
						border-radius: 50%;
						display: flex;
						align-items: center;
						justify-content: center;
						transition: all 0.3s ease;
						border: 1px solid rgba(255, 255, 255, 0.2);
						
						&:active {
							background-color: rgba(255, 255, 255, 0.25);
							transform: scale(0.9);
						}
					}
				}
				
				.ai-modal-body {
					flex: 1;
					position: relative;
					
					.ai-loading-overlay {
						position: absolute;
						top: 0;
						left: 0;
						right: 0;
						bottom: 0;
						background-color: #ffffff;
						display: flex;
						align-items: center;
						justify-content: center;
						z-index: 10;
						
						.ai-loading-content {
							display: flex;
							flex-direction: column;
							align-items: center;
							
							.ai-loading-spinner {
								width: 80rpx;
								height: 80rpx;
								border: 6rpx solid rgba(30, 136, 229, 0.2);
								border-top-color: rgba(30, 136, 229, 0.8);
								border-radius: 50%;
								animation: spin 1.2s linear infinite;
								margin-bottom: 30rpx;
							}
							
							.ai-loading-text {
								font-size: 32rpx;
								color: #666;
								font-weight: 500;
							}
						}
					}
					
					.ai-webview {
						width: 100%;
						height: 100%;
					}
				}
			}
		}
		
		// 导航选择弹窗样式（底部弹窗）
		.navigation-picker {
			position: fixed;
			top: 0;
			left: 0;
			right: 0;
			bottom: 0;
			z-index: 10000;
			
			.picker-mask {
				position: absolute;
				top: 0;
				left: 0;
				right: 0;
				bottom: 0;
				background-color: rgba(0, 0, 0, 0.5);
				z-index: 1;
			}
			
			.picker-content {
				position: absolute;
				left: 0;
				right: 0;
				bottom: 0;
				background-color: #fff;
				border-radius: 20rpx 20rpx 0 0;
				overflow: hidden;
				padding: 0 0 env(safe-area-inset-bottom);
				transform: translateY(100%);
				transition: transform 0.3s ease;
				z-index: 2;
				
				&.picker-content-show {
					transform: translateY(0);
				}
			}
			
			.picker-header {
				height: 100rpx;
				display: flex;
				align-items: center;
				justify-content: center;
				position: relative;
				border-bottom: 1rpx solid #f5f5f5;
				
				.picker-title {
					font-size: 32rpx;
					font-weight: 500;
					color: #333;
				}
				
				.picker-close {
					position: absolute;
					right: 30rpx;
					top: 50%;
					transform: translateY(-50%);
					width: 60rpx;
					height: 60rpx;
					display: flex;
					align-items: center;
					justify-content: center;
					
					.close-icon {
						font-size: 40rpx;
						color: #999;
						font-weight: 300;
					}
				}
			}
			
			.picker-body {
				padding: 30rpx;
				
				.nav-item {
					height: 120rpx;
					display: flex;
					align-items: center;
					background-color: #f8f8f8;
					margin-bottom: 20rpx;
					border-radius: 12rpx;
					padding: 0 30rpx;
					position: relative;
					transition: all 0.2s ease;
					
					&:last-child {
						margin-bottom: 0;
					}
					
					&:active {
						opacity: 0.8;
					}
					
					&.recommended {
						background-color: #f0f8ff;
						border: 1rpx solid #4a90e2;
					}
					
					.nav-icon {
						width: 60rpx;
						height: 60rpx;
						margin-right: 20rpx;
						flex-shrink: 0;
						display: flex;
						align-items: center;
						justify-content: center;
						
						.map-icon {
							width: 100%;
							height: 100%;
						}
					}
					
					.nav-info {
						flex: 1;
						
						.nav-name {
							font-size: 32rpx;
							color: #333;
							font-weight: 500;
							display: block;
							margin-bottom: 4rpx;
						}
						
						.nav-desc {
							font-size: 24rpx;
							color: #666;
							display: block;
						}
					}
					
					.recommend-badge {
						position: absolute;
						top: -8rpx;
						right: -8rpx;
						background: linear-gradient(45deg, #FF6D00, #FF8F00);
						color: #ffffff;
						font-size: 20rpx;
						font-weight: 600;
						padding: 4rpx 12rpx;
						border-radius: 12rpx;
						box-shadow: 0 2rpx 8rpx rgba(255, 109, 0, 0.3);
					}
				}
			}
		}
		
		// 清新纯白下载弹窗样式
		.download-overlay {
			position: fixed;
			top: 0;
			left: 0;
			right: 0;
			bottom: 0;
			background-color: rgba(0, 0, 0, 0.4);
			z-index: 10000;
			display: flex;
			align-items: center;
			justify-content: center;
			backdrop-filter: blur(6rpx);
			animation: fadeIn 0.3s ease-out;
			
			.download-dialog {
				width: 80%;
				max-width: 480rpx;
				background: #ffffff;
				border-radius: 24rpx;
				overflow: hidden;
				box-shadow: 0 20rpx 60rpx rgba(0, 0, 0, 0.1);
				animation: dialogSlideIn 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
				
				.download-content {
					padding: 60rpx 40rpx 40rpx;
					text-align: center;
					
					.download-icon {
						width: 100rpx;
						height: 100rpx;
						margin: 0 auto 30rpx;
						display: flex;
						align-items: center;
						justify-content: center;
						
						.app-logo {
							width: 100%;
							height: 100%;
						}
						
						.default-icon {
							width: 100rpx;
							height: 100rpx;
							background: #f0f0f0;
							border-radius: 20rpx;
							display: flex;
							align-items: center;
							justify-content: center;
							font-size: 40rpx;
							font-weight: 500;
							color: #999;
						}
					}
					
					.download-title {
						font-size: 36rpx;
						font-weight: 600;
						color: #333;
						margin-bottom: 16rpx;
					}
					
					.download-desc {
						font-size: 28rpx;
						color: #666;
						line-height: 1.5;
						margin-bottom: 50rpx;
						padding: 0 20rpx;
					}
					
					.download-buttons {
						display: flex;
						gap: 20rpx;
						
						.btn-cancel,
						.btn-download {
							flex: 1;
							height: 88rpx;
							line-height: 88rpx;
							border-radius: 44rpx;
							font-size: 32rpx;
							font-weight: 500;
							text-align: center;
							transition: all 0.2s ease;
							
							&:active {
								transform: scale(0.96);
							}
						}
						
						.btn-cancel {
							background: #f8f8f8;
							color: #666;
							border: 1rpx solid #f0f0f0;
							
							&:active {
								background: #f0f0f0;
							}
						}
						
						.btn-download {
							background: #4a90e2;
							color: #ffffff;
							box-shadow: 0 4rpx 16rpx rgba(74, 144, 226, 0.3);
							
							&:active {
								background: #3d7bc6;
								box-shadow: 0 2rpx 12rpx rgba(74, 144, 226, 0.25);
							}
						}
					}
				}
			}
		}
	}

	@keyframes fadeIn {
		from {
			opacity: 0;
		}
		to {
			opacity: 1;
		}
	}
	
	@keyframes dialogSlideIn {
		from {
			opacity: 0;
			transform: scale(0.8) translateY(50rpx);
		}
		to {
			opacity: 1;
			transform: scale(1) translateY(0);
		}
	}

	@keyframes modalSlideIn {
		from {
			opacity: 0;
			transform: scale(0.9) translateY(50rpx);
		}
		to {
			opacity: 1;
			transform: scale(1) translateY(0);
		}
	}
	
	@keyframes spin {
		0% {
			transform: rotate(0deg);
		}
		
		100% {
			transform: rotate(360deg);
		}
	}
	
	@keyframes rotateGradient {
		0% {
			transform: rotate(0deg);
		}

		100% {
			transform: rotate(360deg);
		}
	}

	@keyframes rotateGradientReverse {
		0% {
			transform: rotate(360deg) scale(1.1); // 起始角度相反，稍微放大
		}

		50% {
			transform: rotate(180deg) scale(1.05); // 中间缩放变化
		}

		100% {
			transform: rotate(0deg) scale(1.1); // 反向旋转完成
		}
	}

	@keyframes moveWave {
		0% {
			transform: translateX(0) translateY(0);
		}

		100% {
			transform: translateX(50%) translateY(-50%);
		}
	}

	@keyframes moveWaveReverse {
		0% {
			transform: translateX(0) translateY(0);
		}

		100% {
			transform: translateX(-50%) translateY(50%); // 反方向移动
		}
	}

	@keyframes twinkle {
		0%, 100% {
			opacity: 0.4;
		}

		50% {
			opacity: 0.9;
		}
	}

	@keyframes twinkleReverse {
		0%, 100% {
			opacity: 0.6; // 起始和结束透明度更高，颜色更深
		}

		50% {
			opacity: 0.2; // 中间透明度更低，形成反向闪烁
		}
	}

	@keyframes fadeInUp {
		from {
			opacity: 0;
			transform: translateY(40rpx);
		}

		to {
			opacity: 1;
			transform: translateY(0);
		}
	}

	@keyframes floatCloud {
		0%, 100% {
			transform: translateY(0) translateX(0);
		}

		50% {
			transform: translateY(-20rpx) translateX(20rpx);
		}
	}
</style>