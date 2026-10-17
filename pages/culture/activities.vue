<template>
	<view class="activities-page" @touchstart="handleTouchStart" @touchmove="handleTouchMove" @touchend="handleTouchEnd">
		<!-- 滑动指示器 -->
		<view class="swipe-indicator left" v-if="showSwipeIndicator">
			<view class="indicator-arrow">←</view>
			<view class="indicator-text">滑动切换到文化遗产</view>
		</view>
		
		<!-- 顶部导航栏 -->
		<view class="nav-bar" :style="{ paddingTop: statusBarHeight + 'px' }">
			<view class="back-btn" @tap="goBack">
				<uni-icons type="left" size="22" color="#FFFFFF"></uni-icons>
			</view>
			<view class="center-container">
				<view class="tab-switcher">
					<view class="tab" @tap="switchToHeritage">文化遗产</view>
					<view class="tab active">文化活动</view>
				</view>
				<view class="tab-hint">点击切换到文化遗产页面</view>
			</view>
			<view class="my-activities-btn" @tap="goToMyActivities">
				<text>我的活动</text>
			</view>
		</view>
		
		<!-- 地址筛选器 -->
		<view class="filter-section">
			<view class="location-container">
			<view class="location-picker" @tap="showCityPicker">
				<text class="location-icon">📍</text>
				<text class="location-name">{{ currentCity }}</text>
				<text class="location-arrow">▼</text>
				</view>
				
				<view class="auto-location-switch">
					<text>自动定位</text>
					<switch 
						:checked="autoLocationEnabled"
						color="#1E88E5"
						@change="(e) => toggleAutoLocation(e.detail.value)"
						style="transform: scale(0.7);"
					/>
				</view>
			</view>
			
			<!-- 活动类型筛选 -->
			<scroll-view class="filter-types" scroll-x="true" show-scrollbar="false">
				<view 
					v-for="(type, index) in activityTypes" 
					:key="index"
					:class="['type-item', { active: currentType === type.id }]"
					@tap="selectType(type.id)"
				>
					<text>{{ type.name }}</text>
				</view>
			</scroll-view>
		</view>
		
		<!-- 活动列表 -->
		<scroll-view 
			class="activities-list" 
			scroll-y="true" 
			@scrolltolower="loadMore"
			refresher-enabled
			:refresher-triggered="isRefreshing"
			@refresherrefresh="onRefresh"
		>
			<view class="list-content">
				<view class="activity-item" v-for="(activity, index) in activities" :key="index" @tap="viewActivityDetail(activity.id)">
					<image class="activity-image" :src="getImageUrl(activity.cover_image)" mode="aspectFill" @error="handleImageError(index)"></image>
					<view class="activity-info">
						<view class="activity-title">{{ activity.name }}</view>
						<view class="activity-address">{{ activity.address }}</view>
						<view class="activity-date">{{ activity.date_string }}</view>
						<view class="activity-meta">
							<view class="activity-distance">
								<text class="distance-icon">📍</text>
								<text>{{ activity.distance }}km</text>
							</view>
							<view class="navigate-btn" @tap.stop="navigateToActivity(activity)">
								<text>导航</text>
							</view>
						</view>
					</view>
				</view>
				
				<!-- 加载更多状态 -->
				<uni-load-more :status="loadMoreStatus"></uni-load-more>
				
				<!-- 空状态 -->
				<view class="empty-state" v-if="activities.length === 0 && !isLoading">
					<image src="/static/empty.png" mode="aspectFit"></image>
					<text>该地区暂无文化活动</text>
					<view class="reset-btn" @tap="resetFilters">重置筛选</view>
				</view>
			</view>
		</scroll-view>
		
		<!-- 城市选择弹窗 -->
		<view class="city-picker-popup" v-if="showCitySelector">
			<view class="popup-mask" @tap="hideCityPicker"></view>
			<view class="popup-content">
				<view class="popup-header">
					<text class="popup-title">选择城市</text>
					<text class="close-btn" @tap="hideCityPicker">×</text>
				</view>
				<view class="current-location-btn" @tap="useCurrentLocation">
					<text class="location-icon">📍</text>
					<text>使用当前位置</text>
				</view>
				<scroll-view class="city-list" scroll-y="true">
					<view 
						v-for="(city, index) in hotCities" 
						:key="index" 
						class="city-item"
						@tap="selectCity(city)"
					>
						{{ city }}
					</view>
				</scroll-view>
			</view>
		</view>
		
		<!-- 地图弹窗 -->
		<view class="map-popup" v-if="showMapPopup">
			<view class="map-container">
				<view class="map-header">
					<text class="map-title">{{ selectedActivity.name }}</text>
					<view class="close-btn" @tap="closeMapPopup">✕</view>
				</view>
				<map 
					id="activityMap" 
					class="location-map" 
					:latitude="mapLocation.latitude" 
					:longitude="mapLocation.longitude"
					:markers="mapMarkers" 
					scale="14" 
					show-location 
					type="amap" 
					:style="{height: '100%'}"
				></map>
				<view class="map-footer">
					<text class="address">{{ selectedActivity.address }}</text>
					<button class="navigation-btn" @tap="openSystemMap">导航到此处</button>
				</view>
			</view>
		</view>
	</view>
</template>

<script>
import api from '@/api/index.js';
import imageCache from '@/utils/imageCache.js';

export default {
	data() {
		return {
			statusBarHeight: 0,
			currentCity: '山东省',
			currentType: 0,
			isRefreshing: false,
			isLoading: false,
			showCitySelector: false,
			showMapPopup: false,
			loadMoreStatus: 'more',
			page: 1,
			pageSize: 10,
			mapLocation: {
				latitude: 35.461583000000005,
				longitude: 119.54130499999997
			},
			mapMarkers: [],
			selectedActivity: {},
			activities: [],
			activityTypes: [
				{ id: 0, name: '全部' }
			],
			hotCities: ['日照市'],
			userLocation: {
				latitude: 35.461583000000005,
				longitude: 119.54130499999997
			},
			locationTimer: null, // 定位定时器
			autoLocationEnabled: false, // 是否启用自动定位
			touchStartX: 0, // 触摸开始位置X坐标
			touchEndX: 0, // 触摸结束位置X坐标
			currentTouchX: 0, // 当前触摸位置X坐标
			showSwipeIndicator: false, // 是否显示滑动指示器
			swipeThreshold: 50, // 滑动阈值，超过此值显示指示器
			isAnimating: false, // 是否正在执行动画
			baseURL: 'https://api.zwolno.icu' // 添加基础URL
		}
	},
	onLoad() {
		// 获取状态栏高度
		this.statusBarHeight = uni.getSystemInfoSync().statusBarHeight;
		
		// 检查图片缓存
		imageCache.checkImageCache();
		
		// 获取自动定位设置
		try {
			const autoLocationEnabled = uni.getStorageSync('auto_location_enabled');
			if (autoLocationEnabled !== '') {
				this.autoLocationEnabled = autoLocationEnabled;
			}
		} catch (e) {
			console.error('获取存储设置失败:', e);
		}
		
		// 获取上次保存的城市
		try {
			const lastCity = uni.getStorageSync('last_selected_city');
			if (lastCity) {
				this.currentCity = lastCity;
			}
		} catch (e) {
			console.error('获取上次城市失败:', e);
		}
		
		// 获取活动类型
		this.getActivityTypes();
		
		// 先加载活动数据
		this.loadActivities();
		
		// 延迟获取位置，避免加载过程被阻塞
		setTimeout(() => {
			// 尝试获取用户位置
			if (this.autoLocationEnabled) {
				this.getUserLocation();
			}
		}, 500);
	},
	onShow() {
		// 页面显示时检查位置权限
		this.checkLocationSettings();
	},
	onHide() {
		// 页面隐藏时清除定时器
		this.clearLocationTimer();
	},
	onUnload() {
		// 页面卸载时清除定时器
		this.clearLocationTimer();
	},
	methods: {
		// 返回首页
		goBack() {
			uni.reLaunch({
				url: '/pages/index/index'
			});
		},
		
		// 获取活动类型
		async getActivityTypes() {
			try {
				const res = await api.activities.getActivityTypes();
				if(res.code === 200 && res.data) {
					this.activityTypes = res.data;
				} else {
					console.error('获取活动类型失败:', res.msg);
				}
			} catch(e) {
				console.error('获取活动类型出错:', e);
			}
		},
		
		// 获取用户位置
		getUserLocation() {
			// 直接获取位置，不使用uni.authorize
			this.startLocationRequest();
		},
		
		// 开始获取位置请求
		startLocationRequest() {
			uni.showLoading({
				title: '定位中...'
			});
			
			// 添加超时处理
			const locationTimeout = setTimeout(() => {
				uni.hideLoading();
				uni.showToast({
					title: '定位超时，请重试',
					icon: 'none'
				});
			}, 15000); // 15秒超时
			
			uni.getLocation({
				type: 'gcj02',
				geocode: true, // 开启地理编码，可直接获取城市信息
				success: (res) => {
					// 清除超时
					clearTimeout(locationTimeout);
					
					console.log('获取位置成功:', res);
					this.userLocation.latitude = res.latitude;
					this.userLocation.longitude = res.longitude;
					
					// 更新地图位置
					this.updateMapLocation(res.latitude, res.longitude);
					
					// 获取城市名称 - 直接从结果中获取
					if (res.address && res.address.city) {
						this.currentCity = res.address.city;
						console.log('获取到城市:', this.currentCity);
					} else {
						// 如果没有获取到地址，使用备用方法
						this.getLocationCityBackup(res.latitude, res.longitude);
					}
					
					// 更新数据
					this.page = 1;
					this.loadActivities();
					
					uni.showToast({
						title: '位置已更新',
						icon: 'success'
					});
				},
				fail: (err) => {
					// 清除超时
					clearTimeout(locationTimeout);
					
					console.log('获取位置失败:', err);
					
					// 匹配各种定位失败的错误信息模式
					const errorMsg = err.errMsg || '';
					
					if (errorMsg.includes('fail auth deny') || 
						errorMsg.includes('is not enabled') || 
						errorMsg.includes('缺少定位权限') || 
						errorMsg.includes('fail system permission denied')) {
						// 处理各种权限问题
						this.handleLocationPermissionDenied();
					} else {
						uni.showToast({
							title: '定位失败，请手动选择城市',
							icon: 'none',
							duration: 2000
						});
					}
				},
				complete: () => {
					uni.hideLoading();
				}
			});
		},
		
		// 更新地图位置
		updateMapLocation(latitude, longitude) {
			this.mapLocation.latitude = latitude;
			this.mapLocation.longitude = longitude;
		},
		
		// 处理定位权限被拒绝的情况
		handleLocationPermissionDenied() {
			console.log('定位权限被拒绝或定位服务未开启');
			
			// 显示权限引导对话框
			uni.showModal({
				title: '无法获取位置',
				content: '请检查是否已开启定位权限和手机定位功能，您也可以手动选择城市',
				cancelText: '手动选择',
				confirmText: '去设置',
				success: (res) => {
					if (res.confirm) {
						// 尝试打开设置页面
						this.openSystemSettings();
					} else {
						// 显示城市选择器
						this.showCityPicker();
					}
				}
			});
			
			// 尝试获取IP定位作为备选
			this.getLocationByIp();
		},
		
		// 尝试打开系统设置
		openSystemSettings() {
			// 由于不同平台调用方式不同，这里尝试几种可能的方式
			try {
				// 尝试打开应用设置页
				uni.openAppAuthorizeSetting({
					success(res) {
						console.log('打开授权设置页成功');
					},
					fail(err) {
						console.log('打开授权设置页失败，尝试其他方式');
						// 平台特定处理
						// #ifdef APP-PLUS
						if (uni.getSystemInfoSync().platform === 'android') {
							const main = plus.android.runtimeMainActivity();
							const Intent = plus.android.importClass('android.content.Intent');
							const Settings = plus.android.importClass('android.provider.Settings');
							const intent = new Intent(Settings.ACTION_LOCATION_SOURCE_SETTINGS);
							main.startActivity(intent);
						} else if (uni.getSystemInfoSync().platform === 'ios') {
							const UIApplication = plus.ios.import("UIApplication");
							const application = UIApplication.sharedApplication();
							const NSURL = plus.ios.import("NSURL");
							const setting = NSURL.URLWithString("app-settings:");
							application.openURL(setting);
							plus.ios.deleteObject(setting);
							plus.ios.deleteObject(NSURL);
							plus.ios.deleteObject(application);
						}
						// #endif
					}
				});
			} catch (e) {
				console.error('打开系统设置异常:', e);
				uni.showToast({
					title: '请手动前往系统设置开启定位',
					icon: 'none',
					duration: 3000
				});
			}
		},
		
		// 通过IP定位获取大致位置
		getLocationByIp() {
			console.log('尝试通过IP定位获取位置');
			
			// 根据联网信息判断可能的位置
			// 这里简化处理，真实场景可以使用IP定位服务
			const networkType = uni.getNetworkType({
				success: (res) => {
					console.log('网络类型:', res.networkType);
					// 这里仅作示例，实际项目可能需要更复杂的逻辑或API调用
					// 基于网络类型和其他信息推测可能的位置
					
					// 获取系统信息，根据厂商信息作出猜测
					const sysInfo = uni.getSystemInfoSync();
					if (sysInfo) {
						console.log('系统信息:', sysInfo);
						
						// 根据语言设置，推测位置
						if (sysInfo.language) {
							if (sysInfo.language.startsWith('zh')) {
								// 默认使用山西省作为当前位置，为项目所在地
								this.currentCity = '日照市';
							} else if (sysInfo.language.startsWith('en')) {
								this.currentCity = '北京';  // 假设外国用户更可能在首都
							}
						}
					}
				}
			});
		},
		
		// 加载活动数据
		async loadActivities() {
			this.isLoading = true;
			
			try {
				// 构建请求参数
				const params = {
					page: this.page,
					page_size: this.pageSize
				};
				
				// 尝试添加位置信息，如果可用
				if (this.userLocation && this.userLocation.latitude && !isNaN(this.userLocation.latitude)) {
					params.lat = this.userLocation.latitude;
					params.lng = this.userLocation.longitude;
				}
				
				// 添加类型筛选
				if (this.currentType > 0) {
					params.type_id = this.currentType;
				}
				
				// 添加城市筛选
				if (this.currentCity && this.currentCity !== '山西省') {
					params.city = this.currentCity;
				}
				
				console.log('加载活动参数:', params);
				
				// 调用API
				const res = await api.activities.getActivityList(params);
				console.log('获取活动列表响应:', res);
				
				if (res.code === 200 && res.data) {
					// 如果是第一页，直接替换数据，否则添加到现有数据后面
					if (this.page === 1) {
						this.activities = res.data.list || [];
					} else {
						this.activities = [...this.activities, ...(res.data.list || [])];
					}
				
				// 更新加载状态
					if (this.page >= res.data.pagination.total_pages) {
				this.loadMoreStatus = 'noMore';
					} else {
						this.loadMoreStatus = 'more';
					}
				} else {
					uni.showToast({
						title: res.msg || '获取活动失败',
						icon: 'none'
					});
				}
			} catch (e) {
				console.error('加载活动数据出错:', e);
				uni.showToast({
					title: '网络异常，请稍后重试',
					icon: 'none'
				});
				this.loadMoreStatus = 'more';
			} finally {
				this.isLoading = false;
				
				if (this.isRefreshing) {
					this.isRefreshing = false;
					uni.hideLoading();
				}
			}
		},
		
		// 下拉刷新
		onRefresh() {
			this.isRefreshing = true;
			this.page = 1;
			this.loadActivities();
		},
		
		// 加载更多
		loadMore() {
			if (this.loadMoreStatus !== 'more' || this.isLoading) return;
			
			this.loadMoreStatus = 'loading';
			this.page++;
			this.loadActivities();
		},
		
		// 选择活动类型
		selectType(typeId) {
			this.currentType = typeId;
			this.page = 1;
			this.loadActivities();
		},
		
		// 重置筛选条件
		resetFilters() {
			this.currentType = 0;
			this.currentCity = '山西省';
			this.page = 1;
			this.loadActivities();
		},
		
		// 查看活动详情
		viewActivityDetail(activityId) {
			uni.navigateTo({
				url: `/pages/culture/detail?id=${activityId}`
			});
		},
		
		// 显示城市选择器
		showCityPicker() {
			this.showCitySelector = true;
		},
		
		// 隐藏城市选择器
		hideCityPicker() {
			this.showCitySelector = false;
		},
		
		// 使用当前位置
		useCurrentLocation() {
			// 获取位置
			this.startLocationRequest();
			this.hideCityPicker();
			
			// 启用自动定位
			this.autoLocationEnabled = true;
			
			// 存储设置
			uni.setStorageSync('auto_location_enabled', true);
			
			// 开始定时更新
			this.startLocationTimer();
		},
		
		// 选择城市
		selectCity(city) {
			this.currentCity = city;
			this.hideCityPicker();
			
			// 保存选择的城市
			uni.setStorageSync('last_selected_city', city);
			
			// 重新加载活动
			this.page = 1;
			this.loadActivities();
			
			uni.showToast({
				title: `已切换到${city}`,
				icon: 'none'
			});
		},
		
		// 导航到活动地点
		navigateToActivity(activity) {
			this.selectedActivity = activity;
			
			// 设置地图位置
			this.mapLocation = {
				latitude: activity.latitude,
				longitude: activity.longitude
			};
			
			// 设置地图标记
			this.mapMarkers = [{
				id: 1,
				latitude: activity.latitude,
				longitude: activity.longitude,
				title: activity.name,
				iconPath: imageCache.getImageUrl('/static/index/marker1.png', this.baseURL),
				width: 32,
				height: 32,
				callout: {
					content: activity.name,
					color: '#ffffff',
					fontSize: 14,
					borderRadius: 4,
					bgColor: '#1E88E5',
					padding: 5,
					display: 'ALWAYS'
				}
			}];
			
			// 显示地图弹窗
			this.showMapPopup = true;
		},
		
		// 关闭地图弹窗
		closeMapPopup() {
			this.showMapPopup = false;
		},
		
		// 打开系统地图进行导航
		openSystemMap() {
			// 打开系统地图
			uni.openLocation({
				latitude: this.mapLocation.latitude,
				longitude: this.mapLocation.longitude,
				name: this.selectedActivity.name,
				address: this.selectedActivity.address,
				success: () => {
					console.log('地图打开成功');
				},
				fail: (err) => {
					console.error('地图打开失败', err);
					uni.showToast({
						title: '地图打开失败',
						icon: 'none'
					});
				}
			});
		},
		
		// 检查位置设置
		checkLocationSettings() {
			// 如果启用了自动定位，尝试获取位置
			if (this.autoLocationEnabled) {
				this.startLocationTimer();
			}
		},
		
		// 开启定位定时器
		startLocationTimer() {
			// 清除可能存在的旧定时器
			this.clearLocationTimer();
			
			// 创建新的定时器，每3分钟更新一次位置
			this.locationTimer = setInterval(() => {
				console.log('定时更新位置...');
				// 静默更新位置，不显示加载框
				this.silentUpdateLocation();
			}, 3 * 60 * 1000); // 3分钟
		},
		
		// 清除定位定时器
		clearLocationTimer() {
			if (this.locationTimer) {
				clearInterval(this.locationTimer);
				this.locationTimer = null;
			}
		},
		
		// 静默更新位置（不显示加载状态）
		silentUpdateLocation() {
			uni.getLocation({
				type: 'gcj02',
				geocode: true, // 开启地理编码
				success: (res) => {
					console.log('后台更新位置成功:', res);
					
					// 计算新旧位置距离
					const oldLat = this.userLocation.latitude;
					const oldLng = this.userLocation.longitude;
					const newLat = res.latitude;
					const newLng = res.longitude;
					
					// 更新用户位置
					this.userLocation.latitude = newLat;
					this.userLocation.longitude = newLng;
					
					// 更新地图位置
					this.updateMapLocation(newLat, newLng);
					
					// 如果位置变化较大，重新加载数据
					const distance = this.calculateDistance(oldLat, oldLng, newLat, newLng);
					if (distance > 0.5) { // 如果移动超过500米
						console.log('位置变化较大，重新加载活动数据');
						
						// 获取城市名称
						if (res.address && res.address.city) {
							this.currentCity = res.address.city;
							console.log('静默更新获取到城市:', this.currentCity);
						}
						
						this.page = 1;
						this.loadActivities();
					}
				},
				fail: (err) => {
					console.error('后台更新位置失败:', err);
					// 静默模式下，位置更新失败不显示提示，但需要关闭自动定位
					if (this.autoLocationEnabled) {
						console.log('由于定位持续失败，关闭自动定位功能');
						this.autoLocationEnabled = false;
						uni.setStorageSync('auto_location_enabled', false);
						this.clearLocationTimer();
					}
				}
			});
		},
		
		// 计算两点间距离
		calculateDistance(lat1, lng1, lat2, lng2) {
			const R = 6371; // 地球半径，单位km
			const dLat = this.deg2rad(lat2 - lat1);
			const dLng = this.deg2rad(lng2 - lng1);
			const a = 
				Math.sin(dLat/2) * Math.sin(dLat/2) +
				Math.cos(this.deg2rad(lat1)) * Math.cos(this.deg2rad(lat2)) * 
				Math.sin(dLng/2) * Math.sin(dLng/2); 
			const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a)); 
			return R * c; // 距离，单位km
		},
		
		// 角度转弧度
		deg2rad(deg) {
			return deg * (Math.PI/180);
		},
		
		// 添加自动定位控制开关
		toggleAutoLocation(status) {
			this.autoLocationEnabled = status;
			
			// 存储设置
			uni.setStorageSync('auto_location_enabled', status);
			
			if (status) {
				uni.showToast({
					title: '已开启自动定位',
					icon: 'success'
				});
				this.getUserLocation();
				this.startLocationTimer();
			} else {
				uni.showToast({
					title: '已关闭自动定位',
					icon: 'none'
				});
				this.clearLocationTimer();
			}
		},
		
		// 获取图片URL（使用缓存）
		getImageUrl(coverImage) {
			// 使用imageCache.js中的缓存机制
			return imageCache.getImageUrl(
				coverImage,
				this.baseURL,
				'/static/culture/default-activity.jpg'
			);
		},
		
		// 处理图片加载错误
		handleImageError(index) {
			console.error('图片加载失败:', this.activities[index].cover_image);
			this.activities[index].cover_image = '/static/culture/default-activity.jpg';
		},
		
		// 前往我的活动页面
		goToMyActivities() {
			// 获取token检查登录状态
			const token = uni.getStorageSync('token');
			const userInfo = uni.getStorageSync('userInfo');
			
			// 如果用户未登录，显示登录提示
			if (!token || !userInfo) {
				uni.showModal({
					title: '温馨提示',
					content: '您需要登录后才能查看我的活动',
					confirmText: '去登录',
					cancelText: '取消',
					success: (res) => {
						if (res.confirm) {
							// 用户点击去登录，跳转到登录页面
							uni.navigateTo({
								url: '/pages/login/login'
							});
						}
					}
				});
				return; // 终止后续操作
			}
			
			// 用户已登录，正常跳转
			uni.navigateTo({
				url: '/pages/user/activities'
			});
		},
		
		// 切换到文化遗产页面
		switchToHeritage() {
			uni.redirectTo({
				url: '/pages/index/heritage/list',
				success: () => {
					console.log('成功跳转到文化遗产页面');
				},
				fail: (err) => {
					console.error('跳转失败:', err);
					uni.showToast({
						title: '页面跳转失败',
						icon: 'none'
					});
				}
			});
		},
		
		// 处理触摸开始事件
		handleTouchStart(e) {
			// 如果正在动画中，不处理触摸事件
			if (this.isAnimating) return;
			
			this.touchStartX = e.touches[0].clientX;
			this.currentTouchX = this.touchStartX;
			this.showSwipeIndicator = false;
		},
		
		// 处理触摸移动事件
		handleTouchMove(e) {
			// 如果正在动画中，不处理触摸事件
			if (this.isAnimating) return;
			
			this.currentTouchX = e.touches[0].clientX;
			
			// 计算滑动距离
			const swipeDistance = this.currentTouchX - this.touchStartX;
			
			// 如果从左向右滑动超过阈值，显示滑动指示器
			if (swipeDistance > this.swipeThreshold) {
				this.showSwipeIndicator = true;
			} else {
				this.showSwipeIndicator = false;
			}
		},
		
		// 处理触摸结束事件
		handleTouchEnd(e) {
			// 如果正在动画中，不处理触摸事件
			if (this.isAnimating) return;
			
			this.touchEndX = e.changedTouches[0].clientX;
			
			// 计算滑动距离
			const swipeDistance = this.touchEndX - this.touchStartX;
			
			// 如果从左向右滑动超过100px，切换到文化遗产页面
			if (swipeDistance > 100) {
				this.isAnimating = true;
				this.showSwipeIndicator = false;
				
				// 使用uni.navigateTo直接切换，不再使用DOM操作
				this.switchToHeritage();
				setTimeout(() => {
					this.isAnimating = false;
				}, 300);
			} else {
				this.showSwipeIndicator = false;
			}
		}
	}
}
</script>

<style lang="scss">
.activities-page {
	min-height: 100vh;
	background-color: #F9FCFF;
	position: relative;
	
	/* 导航栏 */
	.nav-bar {
		background: linear-gradient(135deg, #1E88E5, #3498DB);
		padding: 10px 20px;
		display: flex;
		align-items: center;
		height: 70px;
		position: relative;
		box-shadow: 0 4px 20px rgba(30, 136, 229, 0.15);
		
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
		
		.center-container {
			flex: 1;
			display: flex;
			flex-direction: column;
			align-items: center;
			justify-content: center;
		}
		
		.tab-switcher {
			display: flex;
			align-items: center;
			background-color: rgba(255, 255, 255, 0.2);
			border-radius: 36rpx;
			padding: 2rpx;
			justify-content: center;
			width: auto;
			
			.tab {
				padding: 14rpx 30rpx;
				border-radius: 30rpx;
				color: rgba(255, 255, 255, 0.9);
				font-size: 32rpx;
				transition: all 0.3s ease;
				font-weight: 500;
				line-height: 1.2;
				
				&.active {
					background-color: #fff;
					color: #1E88E5;
					font-weight: 600;
					box-shadow: 0 2rpx 8rpx rgba(0, 0, 0, 0.1);
				}
				
				&:active {
					transform: scale(0.95);
				}
			}
		}
		
		.tab-hint {
			font-size: 22rpx;
			margin-top: 12rpx;
			color: rgba(255, 255, 255, 0.8);
			opacity: 0.8;
			padding: 4rpx 16rpx;
			background: rgba(255, 255, 255, 0.1);
			border-radius: 20rpx;
			transform: translateY(2rpx);
		}
		
		.title {
			display: none;
		}
		
		.my-activities-btn {
			position: absolute;
			right: 10px;
			top: 55%;
			transform: translateY(-50%);
			font-size: 12px;
			color: #fff;
			padding: 6px 12px;
			border-radius: 16px;
			background-color: rgba(255, 255, 255, 0.2);
			backdrop-filter: blur(5px);
			-webkit-backdrop-filter: blur(5px);
			box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
			border: 1px solid rgba(255, 255, 255, 0.3);
			transition: all 0.3s ease;
			
			&:active {
				transform: translateY(-50%) scale(0.95);
				background-color: rgba(255, 255, 255, 0.25);
			}
		}
	}
	
	/* 筛选区域 */
	.filter-section {
		background-color: #fff;
		padding: 15px;
		margin-bottom: 10px;
		box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
		border-bottom: 1px solid rgba(30, 136, 229, 0.1);
		
		.location-container {
			display: flex;
			align-items: center;
			justify-content: space-between;
			margin-bottom: 15px;
		}
		
		.location-picker {
			display: flex;
			align-items: center;
			flex: 1;
			background-color: rgba(30, 136, 229, 0.05);
			padding: 8px 12px;
			border-radius: 20px;
			transition: all 0.3s ease;
			
			&:active {
				background-color: rgba(30, 136, 229, 0.1);
			}
		}
			
			.location-icon {
				font-size: 15px;
				margin-right: 5px;
			color: #1E88E5;
			}
			
			.location-name {
				font-size: 15px;
				color: #333;
				font-weight: 500;
				margin-right: 5px;
			}
			
			.location-arrow {
				font-size: 12px;
			color: #1E88E5;
			}
		
		.auto-location-switch {
			display: flex;
			align-items: center;
		}
		
		.auto-location-switch text {
			font-size: 12px;
			color: #666;
			margin-right: 4px;
		}
		
		.filter-types {
			white-space: nowrap;
			
			.type-item {
				display: inline-block;
				padding: 8px 15px;
				margin-right: 10px;
				font-size: 14px;
				color: #666;
				background-color: #F5F9FC;
				border-radius: 20px;
				transition: all 0.3s ease;
				border: 1px solid transparent;
				
				&.active {
					background-color: rgba(30, 136, 229, 0.1);
					color: #1E88E5;
					font-weight: bold;
					border-color: rgba(30, 136, 229, 0.2);
				}
				
				&:active {
					transform: scale(0.95);
				}
			}
		}
	}
	
	/* 活动列表 */
	.activities-list {
		height: calc(100vh - 70px - 50px - var(--status-bar-height));
		
		.list-content {
			padding: 15px;
			
			.activity-item {
				background-color: #fff;
				border-radius: 16px;
				margin-bottom: 20px;
				overflow: hidden;
				box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
				transition: transform 0.3s ease, box-shadow 0.3s ease;
				border: 1px solid rgba(30, 136, 229, 0.05);
				position: relative;
				
				&:active {
					transform: scale(0.98);
					box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
				}
				
				.activity-image {
					width: 100%;
					height: 180px;
					object-fit: cover;
					position: relative;
					
					&::after {
						content: '';
						position: absolute;
						bottom: 0;
						left: 0;
						right: 0;
						height: 80px;
						background: linear-gradient(to top, rgba(0,0,0,0.5), transparent);
					}
				}
				
				.activity-info {
					padding: 18px;
					
					.activity-title {
						font-size: 18px;
						font-weight: bold;
						color: #333;
						margin-bottom: 10px;
						line-height: 1.3;
					}
					
					.activity-address {
						font-size: 14px;
						color: #666;
						margin-bottom: 8px;
						display: -webkit-box;
						-webkit-line-clamp: 1;
						-webkit-box-orient: vertical;
						overflow: hidden;
						position: relative;
						padding-left: 20px;
						
						&::before {
							content: '📍';
							position: absolute;
							left: 0;
							top: 0;
							font-size: 14px;
							color: #1E88E5;
						}
					}
					
					.activity-date {
						font-size: 14px;
						color: #FFA000;
						margin-bottom: 15px;
						position: relative;
						padding-left: 20px;
						
						&::before {
							content: '🕒';
							position: absolute;
							left: 0;
							top: 0;
							font-size: 14px;
						}
					}
					
					.activity-meta {
						display: flex;
						justify-content: space-between;
						align-items: center;
						
						.activity-distance {
							display: flex;
							align-items: center;
							background-color: rgba(30, 136, 229, 0.05);
							padding: 6px 12px;
							border-radius: 20px;
							
							.distance-icon {
								font-size: 14px;
								margin-right: 5px;
								color: #1E88E5;
							}
							
							text {
								font-size: 14px;
								color: #555;
							}
						}
						
						.navigate-btn {
							background-color: rgba(30, 136, 229, 0.1);
							color: #1E88E5;
							font-size: 14px;
							padding: 6px 16px;
							border-radius: 20px;
							transition: all 0.3s ease;
							font-weight: 500;
							
							&:active {
								background-color: rgba(30, 136, 229, 0.2);
								transform: scale(0.95);
							}
						}
					}
				}
			}
			
			.empty-state {
				display: flex;
				flex-direction: column;
				align-items: center;
				padding: 60px 0;
				
				image {
					width: 150px;
					height: 150px;
					margin-bottom: 20px;
					opacity: 0.7;
				}
				
				text {
					font-size: 16px;
					color: #999;
					margin-bottom: 25px;
				}
				
				.reset-btn {
					background-color: rgba(30, 136, 229, 0.1);
					color: #1E88E5;
					font-size: 14px;
					padding: 10px 24px;
					border-radius: 24px;
					font-weight: 500;
				}
			}
		}
	}
	
	/* 城市选择弹窗 */
	.city-picker-popup {
		position: fixed;
		top: 0;
		left: 0;
		right: 0;
		bottom: 0;
		z-index: 100;
		
		.popup-mask {
			position: absolute;
			top: 0;
			left: 0;
			right: 0;
			bottom: 0;
			background-color: rgba(0, 0, 0, 0.5);
			backdrop-filter: blur(3px);
			-webkit-backdrop-filter: blur(3px);
		}
		
		.popup-content {
			position: absolute;
			left: 0;
			right: 0;
			bottom: 0;
			background-color: #fff;
			border-radius: 24px 24px 0 0;
			padding-bottom: 30px;
			max-height: 70%;
			display: flex;
			flex-direction: column;
			box-shadow: 0 -10px 30px rgba(0, 0, 0, 0.1);
			animation: slide-up 0.3s ease;
			
			@keyframes slide-up {
				from {
					transform: translateY(100%);
				}
				to {
					transform: translateY(0);
				}
			}
			
			.popup-header {
				display: flex;
				justify-content: space-between;
				align-items: center;
				padding: 20px;
				border-bottom: 1px solid #f0f0f0;
				
				.popup-title {
					font-size: 18px;
					font-weight: bold;
					color: #333;
				}
				
				.close-btn {
					font-size: 24px;
					color: #999;
					width: 36px;
					height: 36px;
					display: flex;
					align-items: center;
					justify-content: center;
					border-radius: 50%;
					background-color: #f5f5f5;
					
					&:active {
						background-color: #eee;
					}
				}
			}
			
			.current-location-btn {
				display: flex;
				align-items: center;
				padding: 15px 20px;
				border-bottom: 1px solid #f0f0f0;
				transition: all 0.2s ease;
				
				&:active {
					background-color: #f9f9f9;
				}
				
				.location-icon {
					margin-right: 8px;
					color: #1E88E5;
				}
				
				text {
					font-size: 16px;
					color: #1E88E5;
				}
			}
			
			.city-list {
				flex: 1;
				padding: 15px;
				
				.city-item {
					display: inline-block;
					width: 30%;
					margin: 1.5%;
					height: 48px;
					background-color: #F5F9FC;
					border-radius: 8px;
					font-size: 14px;
					color: #333;
					text-align: center;
					line-height: 48px;
					transition: all 0.3s ease;
					border: 1px solid transparent;
					
					&:active {
						background-color: rgba(30, 136, 229, 0.1);
						color: #1E88E5;
						border-color: rgba(30, 136, 229, 0.2);
					}
				}
			}
		}
	}
	
	/* 地图弹窗 */
	.map-popup {
		position: fixed;
		top: 0;
		left: 0;
		right: 0;
		bottom: 0;
		background-color: rgba(0, 0, 0, 0.5);
		z-index: 100;
		display: flex;
		justify-content: center;
		align-items: center;
		backdrop-filter: blur(3px);
		-webkit-backdrop-filter: blur(3px);
		animation: fade-in 0.3s ease;
		
		@keyframes fade-in {
			from {
				opacity: 0;
			}
			to {
				opacity: 1;
			}
		}
	}

	.map-container {
		width: 90%;
		height: 80%;
		background-color: #fff;
		border-radius: 24px;
		overflow: hidden;
		display: flex;
		flex-direction: column;
		box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
		animation: scale-in 0.3s ease;
		
		@keyframes scale-in {
			from {
				transform: scale(0.9);
				opacity: 0;
			}
			to {
				transform: scale(1);
				opacity: 1;
			}
		}
	}

	.map-header {
		height: 56px;
		display: flex;
		justify-content: space-between;
		align-items: center;
		padding: 0 20px;
		border-bottom: 1px solid #f0f0f0;
		background-color: rgba(30, 136, 229, 0.05);
	}

	.map-title {
		font-size: 18px;
		font-weight: bold;
		color: #333;
		max-width: 80%;
		white-space: nowrap;
		overflow: hidden;
		text-overflow: ellipsis;
	}

	.close-btn {
		width: 36px;
		height: 36px;
		border-radius: 18px;
		background-color: #f0f0f0;
		display: flex;
		justify-content: center;
		align-items: center;
		font-size: 16px;
		color: #666;
		transition: all 0.3s ease;
		
		&:active {
			background-color: #e0e0e0;
			transform: scale(0.95);
		}
	}

	.location-map {
		flex: 1;
		width: 100%;
	}

	.map-footer {
		height: 110px;
		padding: 15px 20px;
		border-top: 1px solid #f0f0f0;
		display: flex;
		flex-direction: column;
		justify-content: space-between;
		background-color: #fff;
	}

	.address {
		font-size: 15px;
		color: #666;
		line-height: 1.4;
		position: relative;
		padding-left: 24px;
		
		&::before {
			content: '📍';
			position: absolute;
			left: 0;
			top: 0;
			font-size: 16px;
		}
	}

	.navigation-btn {
		height: 48px;
		border-radius: 24px;
		background: linear-gradient(135deg, #1E88E5, #3498DB);
		color: white;
		font-size: 16px;
		font-weight: 500;
		display: flex;
		justify-content: center;
		align-items: center;
		box-shadow: 0 4px 12px rgba(30, 136, 229, 0.2);
		margin: 0;
		transition: all 0.3s ease;
		
		&:active {
			transform: scale(0.98);
			background: linear-gradient(135deg, #1976D2, #2980B9);
			box-shadow: 0 2px 8px rgba(30, 136, 229, 0.15);
		}
	}
	
	/* 滑动指示器 */
	.swipe-indicator {
		position: fixed;
		top: 50%;
		transform: translateY(-50%);
		background-color: rgba(30, 136, 229, 0.8);
		padding: 20rpx;
		border-radius: 10rpx;
		z-index: 1000;
		display: flex;
		align-items: center;
		animation: fadeIn 0.3s ease;
		box-shadow: 0 4rpx 10rpx rgba(0, 0, 0, 0.2);
		
		&.left {
			left: 20rpx;
		}
		
		.indicator-arrow {
			font-size: 36rpx;
			color: #fff;
			margin-right: 10rpx;
			animation: arrowMove 1s infinite;
		}
		
		.indicator-text {
			font-size: 24rpx;
			color: #fff;
		}
	}

	@keyframes arrowMove {
		0%, 100% {
			transform: translateX(0);
		}
		50% {
			transform: translateX(-10rpx);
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
}
</style> 