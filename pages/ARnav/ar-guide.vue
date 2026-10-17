<template>
	<view class="ar-guide-container">
		<!-- 地图容器 全屏显示 -->
		<view class="map-container">
			<!-- 浮动返回按钮 -->
			<view class="floating-back-btn" :style="{ top: statusBarHeight + 20 + 'px' }" @tap="goBack">
				<uni-icons type="left" size="24" color="#ffffff"></uni-icons>
			</view>
			
			<!-- 高德地图定位标注组件 -->
			<lk-amap-location
				class="amap"
				amap-key="96e73cbde91d4316cd2f111ca443674c"
				service-host="http://localhost:8888/"
				:markers="markers"
				:scale="mapScale"
				:toolBar="mapToolBar"
				:infowindowContent="infowindowContent"
				:center="mapCenter"
				:zoom="mapZoom"
				:fitView="!showOnlyCurrentSpot"
				:moveTo="mapMoveTo"
				@map-ready="onMapReady"
				@current-positon="onCurrentPosition"
				@open-info-window="onOpenInfoWindow"
				@error="onMapError"
			></lk-amap-location>
			

			
			<!-- AI数字人导览按钮 -->
			<view class="ai-guide-btn" @tap="openDigitalHuman">
				<view class="ai-icon">AI</view>
				<text class="ai-text">数字人导览</text>
			</view>
			
			<!-- 附近景点按钮（只在单景点模式下显示） -->
			<view class="nearby-spots-btn" v-if="showOnlyCurrentSpot" @tap="loadNearbySpots">
				<view class="nearby-icon">🗺️</view>
				<text class="nearby-text">附近景点</text>
					</view>
					
			<!-- 回到当前景点按钮（只在多景点模式下显示，且有当前景点时） -->
			<view class="back-to-current-btn" v-if="!showOnlyCurrentSpot && currentHeritage.id" @tap="backToCurrentSpot">
				<view class="back-icon">🎯</view>
				<text class="back-text">回到当前</text>
					</view>
					
			<!-- 注意：原有的信息面板已由新插件的信息窗体替代 -->
		</view>
		
		<!-- 加载遮罩 -->
		<view class="loading-mask" v-if="isLoading">
			<view class="loading-content">
				<view class="loading-spinner"></view>
				<text class="loading-text">地图加载中...</text>
			</view>
		</view>
		
		<!-- 悬浮网页显示组件已删除，只保留底部固定的iframe -->
		
		<!-- 数字人悬浮窗 -->
		<view class="digital-human-float" v-if="showDigitalHuman" :class="{ 'minimized': isMinimized }">
			<view class="float-header">
				<text class="float-title">AI数字人导览</text>
				<view class="float-controls">
					<view class="control-btn minimize-btn" @tap="toggleMinimize">
						<uni-icons :type="isMinimized ? 'up' : 'down'" size="16" color="#ffffff"></uni-icons>
					</view>
					<view class="control-btn close-btn" @tap="closeDigitalHuman">
						<uni-icons type="closeempty" size="16" color="#ffffff"></uni-icons>
					</view>
				</view>
			</view>
			<view class="float-body" v-if="!isMinimized">
				<!-- 数字人状态显示 -->
				<view class="digital-human-status" v-if="!digitalHumanReady">
					<view class="status-loading">
						<view class="status-spinner"></view>
						<text class="status-text">数字人加载中...</text>
					</view>
				</view>
				
				<!-- 数字人webview -->
				<web-view 
					ref="digitalHumanWebview"
					:src="digitalHumanUrl" 
					class="digital-human-webview"
					@message="handleDigitalHumanMessage"
					@error="handleWebviewError"
					v-if="showDigitalHuman"
				></web-view>
			</view>
		</view>
		
		<view v-if="iframeShow" class="iframe-container">
			<!-- 关闭按钮 -->
			<view class="iframe-close-btn" @tap="closeIframe">
				<uni-icons type="closeempty" size="20" color="#ffffff"></uni-icons>
			</view>
			
			<iframe 
				style="
					width: 300rpx;
					height: 500rpx;
					border: none;
					border-radius: 12rpx;
					box-shadow: 0 8rpx 30rpx rgba(0, 0, 0, 0.15);
					transform: scale(1.3) translateX(30rpx);
					/* transform-origin: left center; */
					overflow: hidden;
				" 
				src="https://human.zwolno.icu/">
			</iframe>
			<!-- <iframe src="http://human.zwolno.icu/" frameborder="2"></iframe> -->
		</view>
	</view>
</template>

<script>
	import uniIcons from '@/uni_modules/uni-icons/components/uni-icons/uni-icons.vue'
	import lkAmapLocation from '@/uni_modules/lk-amap-location/components/lk-amap-location/lk-amap-location.vue'
	import api from '@/api/index.js'
	
	export default {
		components: {
			uniIcons,
			lkAmapLocation
		},
		data() {
			return {
				iframeShow:false,
				statusBarHeight: 0,
				isLoading: true,
				
				// 当前景点信息（从 detail.vue 传递）
				currentHeritage: {
					id: null,
					name: '',
					category_id: null
				},
				
				// 地图中心坐标（动态设置）
				mapCenter: {
					latitude: 35.54336000000001,  // 默认坐标，将被真实数据覆盖
					longitude: 119.62932999999998
				},
				mapScale: {
					show: true,
					position: 'LB' // 左下角显示比例尺
				},
				
				// 地图缩放级别（当只显示单个景点时使用更高的缩放级别）
				mapZoom: 13, // 默认缩放级别（多景点模式）
				
				// 是否只显示当前景点（从详情页进入时为true）
				showOnlyCurrentSpot: false,
				
				// 地图标记点
				markers: [],
				polylines: [],
				selectedPoi: null,
				
				// 地图上下文
				mapContext: null,
				
				// 地图工具栏控件配置 - 完全禁用
				mapToolBar: null,
				
				// 信息窗体内容（初始化为null避免插件内部错误）
				infowindowContent: null,
				
				// buildings表的真实POI数据
				pois: [],
				
				// 子景点数据
				subSpots: [],
				
				// 默认图标映射
				defaultIcons: {},
				
				// 数字人相关状态
				showDigitalHuman: false,        // 是否显示数字人悬浮窗
				isMinimized: false,             // 是否最小化
				digitalHumanReady: false,       // 数字人是否准备就绪
				digitalHumanUrl: 'https://human.zwolno.icu/',  // 数字人站点URL
				webviewRef: null,               // webview引用
				
				// 地图状态标识
				mapFullyLoaded: false,          // 地图是否完全加载完成
				
				// 地图视角移动参数
				mapMoveTo: null,                // 用于触发地图视角移动
				
				// 视角状态管理
				originalViewPosition: null,     // 原始视角位置
				isInfoWindowOpen: false         // 信息窗体是否打开
			}
		},
		
		onLoad(option) {
			// 获取系统信息
			const systemInfo = uni.getSystemInfoSync();
			this.statusBarHeight = systemInfo.statusBarHeight || 20;
			
			// 打印平台信息用于调试
			console.log('🔍 当前平台:', systemInfo.platform);
			console.log('🎯 图标路径:', this.getIconPath());
			console.log('📱 系统信息:', {
				platform: systemInfo.platform,
				version: systemInfo.version,
				model: systemInfo.model
			});
			
			// 地图全屏显示，不需要计算高度
			
			// 接收从 detail.vue 传递的参数
			if (option) {
				this.currentHeritage.id = option.id ? parseInt(option.id) : null;
				this.currentHeritage.name = option.name ? decodeURIComponent(option.name) : '';
				this.currentHeritage.category_id = option.category_id ? parseInt(option.category_id) : null;
				
				// 如果有景点ID传入，说明是从详情页进入，只显示当前景点
				if (this.currentHeritage.id) {
					this.showOnlyCurrentSpot = true;
					this.mapZoom = 14; // 使用适中的缩放级别以便聚焦单个景点
					console.log('✅ 从详情页进入，只显示当前景点:', this.currentHeritage.name);
				}
				
				console.log('接收到景点参数:', this.currentHeritage);
			}
			
			// 调试：确保数字人按钮状态正确
			console.log('数字人状态:', {
				showDigitalHuman: this.showDigitalHuman,
				isMinimized: this.isMinimized,
				digitalHumanReady: this.digitalHumanReady,
				digitalHumanUrl: this.digitalHumanUrl
			});
			
			// 初始化地图
			this.initMap();
		},
		
		onReady() {
			// 设置全局错误处理器
			this.setupGlobalErrorHandler();
			
			// 延迟设置全局回调方法，确保window对象准备就绪
			this.$nextTick(() => {
				this.setupGlobalCallbacks();
			});
		},
		
		onUnload() {
			// 页面卸载时清理事件监听器
			try {
				uni.$off('previewPoiImage');
				uni.$off('closeInfoWindow');
				console.log('✅ 页面卸载，事件监听器已清理');
			} catch (error) {
				console.error('❌ 清理事件监听器失败:', error);
			}
		},
		
		methods: {
			// 初始化地图
			initMap() {
				console.log('初始化地图，中心坐标:', this.mapCenter);
			},
			
			// 加载buildings表数据
			async loadBuildingsData() {
				this.isLoading = true;
				
				try {
					// 1. 如果有当前景点ID，先获取当前景点详情
					if (this.currentHeritage.id) {
						await this.loadCurrentHeritageDetail();
					}
					
					// 2. 根据模式决定是否获取附近的buildings列表
					if (!this.showOnlyCurrentSpot) {
						// 普通模式：显示附近的景点
					await this.loadNearbyBuildings();
					} else {
						// 单景点模式：只显示当前景点
						console.log('🎯 单景点模式，不加载其他景点');
					}
					
					// 3. 加载子景点数据
					if (this.currentHeritage.id) {
						await this.loadSubSpots();
					}
					
					// 4. 加载POI标记到地图
					this.loadPois();
					
				} catch (error) {
					console.error('加载数据失败:', error);
					uni.showToast({
						title: '加载数据失败',
						icon: 'none'
					});
					
					// 如果API失败，使用默认坐标
					if (!this.showOnlyCurrentSpot) {
					this.loadDefaultPois();
					} else {
						// 单景点模式下失败，显示错误信息
						uni.showModal({
							title: '加载失败',
							content: '无法加载景点信息，请检查网络连接后重试',
							showCancel: false,
							confirmText: '返回',
							success: () => {
								uni.navigateBack();
							}
						});
					}
				} finally {
					this.isLoading = false;
				}
			},
			
			// 获取当前景点详情
			async loadCurrentHeritageDetail() {
				try {
					const res = await api.buildings.getBuildingDetail(this.currentHeritage.id);
					
					if (res && res.code === 200 && res.data) {
						const building = res.data;
						
						// 如果有经纬度信息，设置为地图中心
						if (building.latitude && building.longitude) {
							this.mapCenter = {
								latitude: building.latitude,
								longitude: building.longitude
							};
							
							if (this.showOnlyCurrentSpot) {
								console.log('🎯 单景点模式 - 设置地图中心为当前景点坐标:', this.mapCenter);
								console.log('🔍 使用高缩放级别:', this.mapZoom);
							} else {
							console.log('设置地图中心为当前景点坐标:', this.mapCenter);
							}
						}
						
						// 将当前景点加入POI列表
						this.pois.push({
							id: building.id,
							name: building.name,
							latitude: building.latitude,
							longitude: building.longitude,
							description: building.description || '当前景点',
							icon: this.getIconPath(),
							// 添加图片信息支持
							image: building.image || building.cover_image || building.thumbnail || building.pic_url,
							category: building.category || building.category_name || '文化遗产',
							isCurrent: true // 标记为当前景点
						});
					}
				} catch (error) {
					console.error('获取当前景点详情失败:', error);
				}
			},
			
			// 获取附近的buildings列表
			async loadNearbyBuildings() {
				try {
					const params = {
						page: 1,
						page_size: 20  // 获取20个附近景点
					};
					
					// 如果有分类信息，可以获取同类别的景点
					if (this.currentHeritage.category_id) {
						params.category_id = this.currentHeritage.category_id;
					}
					
					const res = await api.buildings.getBuildingList(params);
					
					if (res && res.code === 200 && res.data && res.data.buildings) {
						const buildings = res.data.buildings;
						
						// 过滤掉当前景点，添加其他景点到POI列表
						buildings.forEach(building => {
							// 跳过当前景点（避免重复）
							if (building.id === this.currentHeritage.id) {
								return;
							}
							
							// 只添加有经纬度信息的景点
							if (building.latitude && building.longitude) {
								this.pois.push({
									id: building.id,
									name: building.name,
									latitude: building.latitude,
									longitude: building.longitude,
									description: building.description || '暂无描述',
									icon: this.getIconPath(),
									// 添加图片信息支持
									image: building.image || building.cover_image || building.thumbnail || building.pic_url,
									category: building.category || building.category_name || '文化遗产',
									isCurrent: false
								});
							}
						});
						
						console.log('加载了buildings数据:', this.pois.length, '个POI');
					}
				} catch (error) {
					console.error('获取附近景点失败:', error);
				}
			},
			
			// 加载子景点数据
			async loadSubSpots() {
				if (!this.currentHeritage.id) {
					console.log('🎯 没有主景点ID，跳过子景点加载');
					return;
				}
				
				try {
					console.log('🎯 开始加载子景点数据，主景点ID:', this.currentHeritage.id);
					
					const res = await api.buildings.getSubSpots(this.currentHeritage.id);
					
					if (res && res.code === 200 && res.data && res.data.subSpots) {
						this.subSpots = res.data.subSpots;
						console.log('✅ 成功加载子景点数据:', this.subSpots.length, '个子景点');
						
						// 将子景点转换为POI格式并添加到pois数组
						this.subSpots.forEach(subSpot => {
							if (subSpot.latitude && subSpot.longitude) {
								this.pois.push({
									id: `sub_${subSpot.id}`, // 添加前缀区分子景点
									name: subSpot.name,
									latitude: subSpot.latitude,
									longitude: subSpot.longitude,
									description: subSpot.description || '子景点',
									icon: this.getSubSpotIconPath(), // 使用子景点图标
									image: subSpot.image || '/static/spot-default.png',
									category: subSpot.spotType || '子景点',
									isCurrent: false,
									isSubSpot: true, // 标记为子景点
									parentBuildingId: this.currentHeritage.id,
									importanceLevel: subSpot.importanceLevel || 1,
									estimatedVisitTime: subSpot.estimatedVisitTime || null,
									arContent: subSpot.arContent || null
								});
							}
						});
						
						console.log('✅ 子景点已添加到POI列表，总POI数量:', this.pois.length);
					} else {
						console.log('🎯 当前景点没有子景点数据');
					}
				} catch (error) {
					console.error('❌ 加载子景点数据失败:', error);
					// 不显示错误提示，因为子景点是可选的
				}
			},
			
			// 获取图标路径（主景点使用location-1.png）
			getIconPath(categoryId) {
				// 根据文档，APP端和H5端的路径格式不同
				// APP端：'static/location/location-1.png' (无前导斜杠)
				// H5端：'/static/location/location-1.png' (有前导斜杠)
				let path;
				// #ifdef APP-PLUS
				path = 'static/location/location-1.png';
				// #endif
				// #ifndef APP-PLUS
				path = '/static/location/location-1.png';
				// #endif
				
				console.log('🎯 使用的主景点图标路径:', path);
				return path;
			},
			
			// 获取子景点图标路径（使用location-2.png）
			getSubSpotIconPath() {
				let path;
				// #ifdef APP-PLUS
				path = 'static/location/location-2.png';
				// #endif
				// #ifndef APP-PLUS
				path = '/static/location/location-2.png';
				// #endif
				
				console.log('🎯 使用的子景点图标路径:', path);
				return path;
			},
			
			// 加载默认POI（备用方案）
			loadDefaultPois() {
				this.pois = [
					{
						id: 'default-1',
						name: '文化遗产展示区',
						latitude: 35.54336000000001,
						longitude: 119.62932999999998,
						description: '这里展示了丰富的文化遗产，包括古代文物、传统工艺品等珍贵藏品。通过AR技术，您可以深入了解每件展品背后的历史故事和文化价值。',
						iconPath: this.getIconPath(),
						image: '/static/index/heritage.png', // 使用项目中的遗产图片
						category: '文化遗产',
						isCurrent: false
					},
					{
						id: 'default-2',
						name: 'AR体验中心',
						latitude: 35.54400000000001,
						longitude: 119.62950000000000,
						description: '最新的AR技术体验中心，提供沉浸式的文化遗产数字化体验。在这里，历史与科技完美融合，为您带来前所未有的视觉盛宴。',
						iconPath: this.getIconPath(),
						image: '/static/index/AR.png', // 使用项目中的AR图片
						category: 'AR体验',
						isCurrent: false
					},
					{
						id: 'default-3',
						name: '历史文化长廊',
						latitude: 35.54300000000001,
						longitude: 119.62900000000000,
						description: '穿越时空的历史文化长廊，展现着悠久的历史变迁。每一处景观都诉说着独特的文化故事，等待您的探索发现。',
						iconPath: this.getIconPath(),
						image: '/static/spot-default.png', // 使用默认景点图片
						category: '历史文化',
						isCurrent: false
					}
				];
				this.loadPois();
			},
			
			// 加载POI标记点（转换为新插件格式）
			loadPois() {
				const iconPath = this.getIconPath();
				console.log('🎯 使用的统一图标路径:', iconPath);
				
				this.markers = this.pois.map((poi, index) => {
					const finalIconPath = poi.icon || iconPath;
					console.log(`📍 景点 ${poi.name} 使用图标:`, finalIconPath, poi.isSubSpot ? '(子景点)' : '(主景点)');
					
					// 根据景点类型设置不同的图标大小
					let width, height;
					if (poi.isCurrent) {
						// 当前景点：最大
						width = height = 50;
					} else if (poi.isSubSpot) {
						// 子景点：小尺寸
						width = height = 25;
					} else {
						// 其他主景点：中等尺寸
						width = height = 40;
					}
					
					return {
						id: poi.id,
						lng: poi.longitude,  // 转换为lng格式
						lat: poi.latitude,   // 转换为lat格式
						title: poi.name,
						icon: finalIconPath,       // 优先使用POI自己的图标，否则使用默认图标
						width: width,
						height: height,
						anchor: 'bottom-center',
						// 存储额外信息用于信息窗体
						poiData: {
							...poi,
							index: index
						}
					};
				});
				
				console.log('✅ 已加载POI标记:', this.markers.length, '个');
				console.log('📋 所有标记配置:', this.markers.map(m => ({
					name: m.title, 
					icon: m.icon,
					width: m.width,
					height: m.height,
					lng: m.lng,
					lat: m.lat
				})));
			},
			
			// 返回上一页
			goBack() {
				uni.navigateBack();
			},
			

			
			// 注意：缩放功能现在由新插件的toolBar控件提供
			
			// ============== 新插件事件处理方法 ==============
			
			// 地图准备就绪事件
			onMapReady() {
				console.log('地图准备就绪');
				
				// 延迟初始化，确保地图完全加载
				setTimeout(() => {
					this.mapFullyLoaded = true;
					console.log('✅ 地图完全加载完成');
					
					// 原有的地图初始化逻辑
					this.loadBuildingsData();
					
					// 额外调试：检查地图和标记状态
					setTimeout(() => {
						console.log('当前标记数量:', this.markers.length);
						console.log('标记详情:', this.markers);
						
						// 删除定位成功提示
					}, 1500);
				}, 1000); // 增加延迟时间确保地图组件完全初始化
			},
			
			// 获取当前位置事件
			onCurrentPosition(location) {
				console.log('当前位置:', location);
				// 更新地图中心
				this.mapCenter = {
					latitude: location.lat,
					longitude: location.lng
				};
			},
			
			// 打开信息窗体事件
			onOpenInfoWindow(index) {
				console.log('打开信息窗体，标记索引:', index);
				
				// 检查地图是否完全加载
				if (!this.mapFullyLoaded) {
					console.warn('⚠️ 地图尚未完全加载，延迟处理信息窗体请求');
					// 延迟重试
					setTimeout(() => {
						if (this.mapFullyLoaded) {
							this.onOpenInfoWindow(index);
						} else {
							console.warn('⚠️ 地图加载超时，使用降级方案');
							this.handleInfoWindowFallback(index);
						}
					}, 1000);
					return;
				}
				
				// 安全检查：确保markers和index有效
				if (!this.markers || index < 0 || index >= this.markers.length) {
					console.warn('⚠️ 无效的标记索引:', index);
					return;
				}
				
				const marker = this.markers[index];
				if (marker && marker.poiData) {
					const poi = marker.poiData;
					
					// 创建自定义信息窗体内容（包含内联样式）

					
					// 获取景点图片（优先使用API返回的图片，否则使用默认图片）
					const poiImage = poi.image || poi.cover_image || poi.thumbnail || '/static/spot-default.png';
					
					const contentHtml = `
						<style>
							.custom-info-window {
								min-width: 240px;
								max-width: 280px;
								background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
								border-radius: 10px;
								box-shadow: 0 6px 18px rgba(0, 0, 0, 0.15);
								overflow: hidden;
								font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
								border: 1px solid rgba(30, 136, 229, 0.1);
							}
							.info-header {
								background: linear-gradient(135deg, #1E88E5 0%, #00ACC1 100%);
								padding: 9px 12px;
								position: relative;
								overflow: hidden;
							}
							.header-content {
								display: flex;
								align-items: center;
								justify-content: space-between;
								gap: 8px;
							}
							.header-right {
								display: flex;
								align-items: center;
								gap: 8px;
							}
							.close-btn {
								background: rgba(255, 255, 255, 0.2);
								color: #ffffff;
								border: none;
								border-radius: 50%;
								width: 20px;
								height: 20px;
								display: flex;
								align-items: center;
								justify-content: center;
								cursor: pointer;
								font-size: 14px;
								font-weight: bold;
								transition: all 0.2s ease;
								flex-shrink: 0;
							}
							.close-btn:hover {
								background: rgba(255, 255, 255, 0.3);
								transform: scale(1.1);
							}
							.close-btn:active {
								transform: scale(0.9);
							}
							.poi-title {
								color: #ffffff;
								font-size: 14px;
								font-weight: bold;
								margin: 0;
								text-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
								flex: 1;
							}
							.poi-category {
								color: rgba(255, 255, 255, 0.9);
								font-size: 10px;
								background: rgba(255, 255, 255, 0.2);
								padding: 2px 6px;
								border-radius: 10px;
								font-weight: 500;
								flex-shrink: 0;
								white-space: nowrap;
							}
							.poi-image-container {
								width: 100%;
								height: 100px;
								position: relative;
								overflow: hidden;
								background: linear-gradient(45deg, #f0f0f0, #e0e0e0);
								cursor: pointer;
								transition: transform 0.2s ease;
							}
							.poi-image-container:hover {
								transform: scale(1.02);
							}
							.poi-image-container:active {
								transform: scale(0.98);
							}
							.poi-image {
								width: 100%;
								height: 100%;
								object-fit: cover;
								transition: transform 0.3s ease;
							}
							.poi-image:hover {
								transform: scale(1.05);
							}
							.image-overlay {
								position: absolute;
								bottom: 0;
								left: 0;
								right: 0;
								background: linear-gradient(transparent, rgba(0,0,0,0.6));
								color: white;
								padding: 11px;
								font-size: 10px;
								opacity: 0;
								transition: opacity 0.3s ease;
							}
							.poi-image-container:hover .image-overlay {
								opacity: 1;
							}
							.image-placeholder {
								width: 100%;
								height: 100%;
								display: flex;
								flex-direction: column;
								align-items: center;
								justify-content: center;
								background: linear-gradient(135deg, #e3f2fd, #bbdefb);
								color: #1976d2;
								font-size: 14px;
							}
							.placeholder-icon {
								font-size: 24px;
								margin-bottom: 6px;
								opacity: 0.7;
							}
							.info-content {
								padding: 12px;
							}
							.poi-description {
								color: #666666;
								font-size: 12px;
								line-height: 1.4;
								margin: 0 0 12px 0;
								text-align: justify;
								max-height: 80px;
								overflow-y: auto;
								scrollbar-width: none; /* Firefox */
								-ms-overflow-style: none; /* IE 10+ */
							}
							.poi-description::-webkit-scrollbar {
								display: none; /* Chrome, Safari, Opera */
							}
							.poi-meta {
								display: flex;
								gap: 12px;
								margin-bottom: 12px;
								font-size: 10px;
								color: #888;
							}
							.meta-item {
								display: flex;
								align-items: center;
								gap: 3px;
							}

						</style>
						<div class="custom-info-window">
							<div class="info-header">
															<div class="header-content">
								<h3 class="poi-title">${poi.name}</h3>
								<div class="header-right">
									<span class="poi-category">${poi.isSubSpot ? '🔸 子景点' : (this.showOnlyCurrentSpot ? '🎯 专注模式' : (poi.isCurrent ? '📍 当前景点' : '🏛️ 附近景点'))}</span>
								</div>
							</div>
							</div>
							<div class="poi-image-container" onclick="window.previewPoiImage && window.previewPoiImage('${poiImage}', '${poi.name}')">
								<img class="poi-image" 
									 src="${poiImage}" 
									 alt="${poi.name}"
									 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
								<div class="image-placeholder" style="display: none;">
									<div class="placeholder-icon">🏛️</div>
									<div>暂无图片</div>
								</div>
								<div class="image-overlay">
									<div>${poi.isSubSpot ? '子景点详情' : (poi.isCurrent ? '当前所在景点' : '点击查看详情')}</div>
									<div style="font-size: 8px; margin-top: 3px;">👆 点击查看大图</div>
								</div>
							</div>
							<div class="info-content">
								<div class="poi-meta">
									<div class="meta-item">
										<span>📍</span>
										<span>${poi.category || '文化遗产'}</span>
									</div>
									${poi.isSubSpot ? `
									<div class="meta-item">
										<span>⭐</span>
										<span>重要度: ${poi.importanceLevel}/3</span>
									</div>
									${poi.estimatedVisitTime ? `
									<div class="meta-item">
										<span>⏰</span>
										<span>${poi.estimatedVisitTime}分钟</span>
									</div>
									` : ''}
									` : `
									<div class="meta-item">
										<span>⭐</span>
										<span>推荐游览</span>
									</div>
									<div class="meta-item">
										<span>🎯</span>
										<span>AR导览</span>
									</div>
									`}
								</div>
								<p class="poi-description">${poi.description || '这是一处具有重要历史文化价值的景点，承载着丰富的历史故事和文化内涵。通过AR技术，您可以更直观地了解这里的历史变迁和文化特色。'}</p>
							</div>
						</div>
					`;
					
					// 更新信息窗体内容和位置（添加延迟确保地图完全准备）
					// 先清除旧的信息窗体
					this.infowindowContent = null;
					
					this.$nextTick(() => {
						try {
							// 延迟一小段时间确保旧信息窗体被清除
							setTimeout(() => {
								this.infowindowContent = {
									content: contentHtml,
									position: [poi.longitude, poi.latitude]
								};
								
								// 自动移动地图视角到标注点位置
								this.moveMapToMarker(poi);
								
								console.log('✅ 信息窗体内容已更新并移动视角');
							}, 100);
							
						} catch (error) {
							console.error('❌ 更新信息窗体内容失败:', error);
							// 降级方案：显示提示信息
							uni.showToast({
								title: '信息窗体加载失败，请使用降级方案',
								icon: 'none',
								duration: 2000
							});
							// 调用降级处理
							this.handleInfoWindowFallback(index);
						}
					});
					
					// 设置选中的POI
					this.selectedPoi = poi;
					
					// 不再自动触发数字人朗读，只显示信息窗体
				}
			},
			
			// 地图错误处理事件
			onMapError(error) {
				console.error('地图加载错误:', error);
				
				// 特殊处理clearInfoWindow相关错误
				if (error && (error.includes && error.includes('clearInfoWindow') || 
					error.message && error.message.includes('clearInfoWindow'))) {
					console.warn('⚠️ clearInfoWindow方法调用失败，这通常是因为信息窗体未正确初始化');
					// 不显示错误提示，这是内部错误
					return;
				}
				
				// 显示用户友好的错误提示
				let errorMessage = '地图加载失败';
				if (error && typeof error === 'string') {
					if (error.includes('key') || error.includes('Key')) {
						errorMessage = '请配置正确的高德地图API Key';
					} else if (error.includes('network') || error.includes('Network')) {
						errorMessage = '网络连接失败，请检查网络';
					}
				}
				
				uni.showToast({
					title: errorMessage,
					icon: 'none',
					duration: 3000
				});
			},
			
			// 移动地图视角到指定标记点
			moveMapToMarker(poi) {
				try {
					// 记录原始位置（如果还没有记录的话）
					if (!this.originalViewPosition && !this.isInfoWindowOpen) {
						this.originalViewPosition = {
							latitude: this.mapCenter.latitude,
							longitude: this.mapCenter.longitude,
							zoom: this.mapZoom
						};
						console.log('📝 记录原始视角位置:', this.originalViewPosition);
					}
					
					// 标记信息窗体已打开
					this.isInfoWindowOpen = true;
					
					// 使用插件的 moveTo 功能来移动地图视角
					const targetZoom = this.showOnlyCurrentSpot ? 14 : 15;
					
					// 计算向上偏移的位置（纬度增加约0.001度，相当于向上移动约100米）
					const offsetLatitude = poi.latitude + 0.0008;
					
					// 设置 moveTo 参数触发地图视角移动
					this.mapMoveTo = {
						latitude: offsetLatitude,
						longitude: poi.longitude,
						zoom: targetZoom,
						timestamp: Date.now() // 添加时间戳确保每次都能触发更新
					};
					
					console.log(`🎯 移动地图视角到: ${poi.name} (${offsetLatitude}, ${poi.longitude}), 缩放级别: ${targetZoom}`);
					
					// 删除视觉反馈提示
					
				} catch (error) {
					console.error('❌ 移动地图视角失败:', error);
				}
			},
			
			// 关闭信息窗体
			closeInfoWindow() {
				try {
					// 清除信息窗体
					this.infowindowContent = null;
					
					// 恢复原始视角
					this.restoreOriginalView();
					
					console.log('✅ 信息窗体已关闭');
				} catch (error) {
					console.error('❌ 关闭信息窗体失败:', error);
				}
			},
			
			// 恢复原始视角
			restoreOriginalView() {
				try {
					if (this.originalViewPosition && this.isInfoWindowOpen) {
						// 恢复到原始位置
						this.mapMoveTo = {
							latitude: this.originalViewPosition.latitude,
							longitude: this.originalViewPosition.longitude,
							zoom: this.originalViewPosition.zoom,
							timestamp: Date.now()
						};
						
						console.log('🔄 恢复原始视角位置:', this.originalViewPosition);
						
						// 重置状态
						this.isInfoWindowOpen = false;
						this.originalViewPosition = null;
						
						// 给用户反馈
						uni.showToast({
							title: '↩️ 已恢复原始视角',
							icon: 'none',
							duration: 1000
						});
					}
				} catch (error) {
					console.error('❌ 恢复原始视角失败:', error);
				}
			},
			
			// 注意：原有的地图事件处理方法已由新插件的事件系统替代
			
			// 注意：closeInfoPanel 方法已由新插件的信息窗体系统替代
			
			// ============== 全局错误处理 ==============
			
			// 设置全局错误处理器
			setupGlobalErrorHandler() {
				// #ifdef H5
				if (typeof window !== 'undefined') {
					// 捕获全局JavaScript错误
					const originalOnError = window.onerror;
					window.onerror = (message, source, lineno, colno, error) => {
						// 检查是否是clearInfoWindow相关错误
						if (message && (
							message.includes('clearInfoWindow') || 
							message.includes('Cannot read properties of undefined')
						)) {
							console.warn('⚠️ 捕获到信息窗体相关错误，已自动处理:', message);
							// 不让错误继续传播
							return true;
						}
						
						// 其他错误继续由原处理器处理
						if (originalOnError) {
							return originalOnError(message, source, lineno, colno, error);
						}
						return false;
					};
					
					// 捕获Promise未处理的rejection
					const originalOnUnhandledRejection = window.onunhandledrejection;
					window.onunhandledrejection = (event) => {
						if (event.reason && event.reason.message && 
							event.reason.message.includes('clearInfoWindow')) {
							console.warn('⚠️ 捕获到信息窗体Promise错误，已自动处理:', event.reason.message);
							event.preventDefault();
							return;
						}
						
						if (originalOnUnhandledRejection) {
							originalOnUnhandledRejection(event);
						}
					};
				}
				// #endif
				
				console.log('✅ 全局错误处理器已设置');
			},
			
			// ============== 信息窗体回调方法 ==============
			
			// 全局导航回调方法
			setupGlobalCallbacks() {
				try {
					// 只保留图片预览功能
					// #ifdef H5
					if (typeof window !== 'undefined') {
						// 图片预览回调
						window.previewPoiImage = (imageUrl, title) => {
							console.log('图片预览回调被调用:', imageUrl, title);
							this.previewPoiImage(imageUrl, title);
						};
						
						// 关闭信息窗体回调
						window.closeInfoWindow = () => {
							console.log('关闭信息窗体回调被调用');
							this.closeInfoWindow();
						};
						
						console.log('✅ H5环境回调方法设置成功');
					}
					// #endif
					
					// 使用uni-app的事件总线作为备用方案
					uni.$on('previewPoiImage', (data) => {
						console.log('事件总线图片预览回调被调用:', data);
						this.previewPoiImage(data.imageUrl, data.title);
					});
					
					uni.$on('closeInfoWindow', () => {
						console.log('事件总线关闭信息窗体回调被调用');
						this.closeInfoWindow();
					});
					
				} catch (error) {
					console.error('❌ 设置回调方法失败:', error);
				}
			},
			

			
			// 信息窗体降级处理方案
			handleInfoWindowFallback(index) {
				console.log('🔄 使用信息窗体降级方案');
				
				if (!this.markers || index < 0 || index >= this.markers.length) {
					return;
				}
				
				const marker = this.markers[index];
				if (marker && marker.poiData) {
					const poi = marker.poiData;
					
					// 移动地图视角到标注点位置
					this.moveMapToMarker(poi);
					
					// 显示带图片的信息模态框
					this.showPoiDetailModal(poi, index);
					
					// 不再自动触发数字人朗读，用户可以手动点击AR查看按钮体验
				}
			},
			
			// 显示景点详情模态框
			showPoiDetailModal(poi, index) {
				const poiImage = poi.image || poi.cover_image || poi.thumbnail || '/static/spot-default.png';
				const categoryIcon = this.showOnlyCurrentSpot ? '🎯' : (poi.isCurrent ? '📍' : '🏛️');
				const categoryText = this.showOnlyCurrentSpot ? '专注模式' : (poi.isCurrent ? '当前景点' : '附近景点');
				
				// 创建详情描述
				const detailContent = `${categoryIcon} ${categoryText}
				
🖼️ 景点图片：${poiImage ? '已加载' : '暂无图片'}
📖 景点简介：
${poi.description || '这是一处具有重要历史文化价值的景点，承载着丰富的历史故事和文化内涵。'}

💡 您可以通过底部的AI数字人导览按钮启动语音讲解服务。`;
				
				uni.showModal({
					title: `🏛️ ${poi.name}`,
					content: detailContent,
					showCancel: false,
					confirmText: '我知道了',
					success: (res) => {
						console.log('用户查看了景点信息');
					}
				});
				
				// 如果有图片，尝试预显示（在支持的平台上）
				if (poiImage && poiImage !== '/static/spot-default.png') {
					console.log(`🖼️ 景点图片链接: ${poiImage}`);
					
					// 可以通过uni.previewImage预览图片
					setTimeout(() => {
				uni.showToast({
							title: '👆 长按可预览景点图片',
							icon: 'none',
					duration: 2000
				});
					}, 1000);
				}
			},
			
			// 预览景点图片
			previewPoiImage(imageUrl, title) {
				console.log('🖼️ 预览景点图片:', imageUrl, title);
				
				// 检查图片URL是否有效
				if (!imageUrl || imageUrl === '/static/spot-default.png') {
					uni.showToast({
						title: '暂无可预览的图片',
						icon: 'none',
						duration: 2000
					});
					return;
				}
				
				// 使用uni.previewImage预览图片
				uni.previewImage({
					urls: [imageUrl],
					current: imageUrl,
					indicator: 'number',
					loop: false,
					success: () => {
						console.log('✅ 图片预览成功');
					},
					fail: (err) => {
						console.error('❌ 图片预览失败:', err);
						
						// 降级方案：显示图片信息
						uni.showModal({
							title: `🖼️ ${title}`,
							content: `图片链接：${imageUrl}\n\n点击"确定"尝试在浏览器中打开图片`,
							showCancel: true,
							cancelText: '取消',
							confirmText: '打开',
							success: (res) => {
								if (res.confirm) {
									// 尝试在浏览器中打开
									// #ifdef H5
									if (typeof window !== 'undefined') {
										window.open(imageUrl, '_blank');
									}
									// #endif
									
									// #ifndef H5
									uni.setClipboardData({
										data: imageUrl,
										success: () => {
											uni.showToast({
												title: '图片链接已复制',
												icon: 'success'
											});
										}
									});
									// #endif
								}
							}
						});
					}
				});
			},
			
			// 注意：原有的 navigateToPoi 和 viewPoiInAR 方法已由基于索引的新方法替代
			

			
			// 加载附近景点（从单景点模式切换到多景点模式）
			async loadNearbySpots() {
				uni.showModal({
					title: '🗺️ 查看附近景点',
					content: '是否要显示当前景点附近的其他景点？这将切换到多景点浏览模式。',
					confirmText: '显示附近景点',
					cancelText: '保持当前',
					success: async (res) => {
						if (res.confirm) {
							// 切换到多景点模式
							this.showOnlyCurrentSpot = false;
							this.mapZoom = 13; // 降低缩放级别以显示更多区域
							
							uni.showLoading({
								title: '加载附近景点...'
							});
							
							try {
								// 加载附近景点
								await this.loadNearbyBuildings();
								
								// 加载当前景点的子景点（如果有的话）
								if (this.currentHeritage.id) {
									await this.loadSubSpots();
								}
								
								// 重新加载POI标记
								this.loadPois();
								
								uni.hideLoading();
								uni.showToast({
									title: '✅ 已显示附近景点',
									icon: 'none',
									duration: 2000
								});
								
								console.log('✅ 已切换到多景点模式，显示', this.pois.length, '个景点');
								
							} catch (error) {
								uni.hideLoading();
								console.error('加载附近景点失败:', error);
								uni.showToast({
									title: '加载附近景点失败',
									icon: 'none'
								});
							}
						}
					}
				});
			},
			
			// 回到当前景点（从多景点模式切换到单景点模式）
			async backToCurrentSpot() {
				if (!this.currentHeritage.id) {
					uni.showToast({
						title: '无当前景点信息',
						icon: 'none'
					});
					return;
				}
				
				uni.showModal({
					title: '🎯 回到当前景点',
					content: `是否要回到${this.currentHeritage.name || '当前景点'}？这将切换到专注模式，只显示当前景点。`,
					confirmText: '回到当前',
					cancelText: '保持多景点',
					success: async (res) => {
						if (res.confirm) {
							// 切换到单景点模式
							this.showOnlyCurrentSpot = true;
							this.mapZoom = 14; // 使用适中缩放级别聚焦当前景点
							
							uni.showLoading({
								title: '定位当前景点...'
							});
							
							try {
								// 清空POI列表并重新加载当前景点
								this.pois = [];
								
								// 重新加载当前景点详情（确保地图中心正确）
								if (this.currentHeritage.id) {
									await this.loadCurrentHeritageDetail();
									// 重新加载子景点数据
									await this.loadSubSpots();
								}
								
								// 重新加载POI标记（显示当前景点及其子景点）
								this.loadPois();
								
								// 确保地图中心正确设置
								if (this.pois.length > 0 && this.pois[0].isCurrent) {
									this.mapCenter = {
										latitude: this.pois[0].latitude,
										longitude: this.pois[0].longitude
									};
								}
								
								uni.hideLoading();
								// 删除定位成功提示
								
								console.log('✅ 已切换到单景点专注模式:', this.currentHeritage.name);
								
							} catch (error) {
								uni.hideLoading();
								console.error('回到当前景点失败:', error);
								uni.showToast({
									title: '定位当前景点失败',
									icon: 'none'
								});
							}
						}
					}
				});
			},
			
			// ============== 数字人相关方法 ==============
			
			// 打开数字人
			openDigitalHuman() {
				console.log('🎯 [数字人] 点击AI数字人导览按钮');
				
				// 振动反馈
				uni.vibrateShort({
					success: function () {
						console.log('✅ 振动反馈成功');
					}
				});
				
				// 切换iframe显示状态
				this.iframeShow = !this.iframeShow;
				console.log('📊 iframe显示状态:', this.iframeShow);
			},
			
			// 关闭iframe
			closeIframe() {
				this.iframeShow = false;
				console.log('🔒 iframe已关闭');
			},
			
			// 悬浮网页相关方法已删除，只保留底部固定iframe
			
			// 关闭数字人
			closeDigitalHuman() {
				this.showDigitalHuman = false;
				this.isMinimized = false;
				this.digitalHumanReady = false;
			},
			
			// 切换最小化状态
			toggleMinimize() {
				this.isMinimized = !this.isMinimized;
			},
			
			// 处理数字人webview消息
			handleDigitalHumanMessage(event) {
				console.log('收到数字人消息:', event.detail.data);
				
				const data = event.detail.data[0]; // uni-app webview消息格式
				
				if (data.type === 'avatarReady') {
					this.digitalHumanReady = true;
					uni.showToast({
						title: '🤖 数字人准备就绪，正在播放欢迎语...',
						icon: 'success',
						duration: 3000
					});
				} else if (data.type === 'welcomeComplete') {
					console.log('✅ 数字人欢迎语播放完成');
					uni.showToast({
						title: '👋 欢迎语播放完成！点击景点标记开始导览',
						icon: 'none',
						duration: 3000
					});
					
					// 显示引导提示
					setTimeout(() => {
						uni.showModal({
							title: '🗺️ 使用提示',
							content: '点击地图上的景点标记，数字人将为您详细介绍景点的历史文化背景。您也可以点击信息面板中的"AR查看"按钮获得更详细的介绍。',
							showCancel: false,
							confirmText: '我知道了',
							success: (res) => {
								console.log('用户确认了使用提示');
							}
						});
					}, 2000);
					
				} else if (data.type === 'welcomeError') {
					console.error('❌ 数字人欢迎语播放失败:', data.error);
					uni.showToast({
						title: '⚠️ 欢迎语播放失败，请手动体验功能',
						icon: 'none',
						duration: 3000
					});
					
					// 仍然显示使用提示，但不等待
					setTimeout(() => {
						uni.showModal({
							title: '📖 功能说明',
							content: '数字人连接暂时不稳定，但您仍可以正常使用导览功能。点击地图上的景点标记即可尝试语音介绍功能。',
							showCancel: false,
							confirmText: '继续使用',
							success: (res) => {
								console.log('用户选择继续使用');
							}
						});
					}, 1000);
					
				} else if (data.type === 'initError') {
					console.error('❌ 数字人初始化失败:', data.error);
					this.digitalHumanReady = false;
					uni.showToast({
						title: '⚠️ 数字人初始化失败: ' + data.error,
						icon: 'none',
						duration: 3000
					});
				} else if (data.type === 'readSuccess') {
					console.log('数字人朗读成功:', data.text);
				} else if (data.type === 'readError') {
					console.error('数字人朗读失败:', data.error);
					uni.showToast({
						title: '朗读失败: ' + data.error,
						icon: 'none',
						duration: 2000
					});
				}
			},
			
			// 处理webview错误
			handleWebviewError(error) {
				console.error('数字人webview加载错误:', error);
				uni.showToast({
					title: '数字人加载失败',
					icon: 'none',
					duration: 2000
				});
			},
			
			// 向数字人发送朗读指令
			sendTextToDigitalHuman(text) {
				if (!this.showDigitalHuman) {
					// 如果数字人未开启，先开启
					this.openDigitalHuman();
					
					// 等待数字人准备就绪后再发送
					const checkReady = () => {
						if (this.digitalHumanReady) {
							this.postMessageToWebview(text);
						} else {
							setTimeout(checkReady, 500);
						}
					};
					setTimeout(checkReady, 1000);
				} else if (this.digitalHumanReady) {
					this.postMessageToWebview(text);
				} else {
					uni.showToast({
						title: '数字人尚未准备就绪',
						icon: 'none'
					});
				}
			},
			
			// 向webview发送消息
			postMessageToWebview(text) {
				try {
					// 获取webview组件
					const webview = this.$refs.digitalHumanWebview;
					if (webview) {
						// 向webview发送消息
						webview.postMessage({
							data: {
								type: 'readText',
								text: text
							}
						});
						
						console.log('已发送朗读指令:', text);
					} else {
						console.error('无法获取webview引用');
					}
				} catch (error) {
					console.error('发送消息到webview失败:', error);
				}
			}
		}
	}
</script>

<style lang="scss">
	.ar-guide-container {
		width: 100%;
		height: 100vh;
		position: relative;
		background-color: #f5f5f5;
	}
	

	
	/* 地图容器 - 全屏显示 */
	.map-container {
		width: 100%;
		height: 100vh;
		position: relative;
		
		.amap {
			width: 100%;
			height: 100%;
		}
		
		/* 浮动返回按钮 */
		.floating-back-btn {
			position: absolute;
			left: 30rpx;
			width: 90rpx;
			height: 90rpx;
			border-radius: 50%;
			background: linear-gradient(135deg, #1E88E5, #00ACC1);
			display: flex;
			align-items: center;
			justify-content: center;
			box-shadow: 0 8rpx 20rpx rgba(30, 136, 229, 0.4);
			z-index: 1000;
			transition: all 0.3s ease;
			border: 3rpx solid rgba(255, 255, 255, 0.3);
			
			&:active {
				transform: scale(0.9);
				box-shadow: 0 6rpx 16rpx rgba(30, 136, 229, 0.5);
			}
			
			&:hover {
				transform: scale(1.05);
				box-shadow: 0 10rpx 25rpx rgba(30, 136, 229, 0.5);
			}
		}
		
		/* 悬浮网页组件样式已删除 */

		
		/* AI数字人导览按钮 */
		.ai-guide-btn {
			position: absolute;
			bottom: 40rpx;
			left: 50%;
			transform: translateX(-50%);
			width: 200rpx;
			height: 100rpx;
			background: linear-gradient(135deg, #FF6B35, #F7931E);
			border-radius: 50rpx;
			display: flex;
			flex-direction: column;
			align-items: center;
			justify-content: center;
			box-shadow: 0 8rpx 20rpx rgba(255, 107, 53, 0.4);
			transition: all 0.3s ease;
			z-index: 100;
			
			&:active {
				transform: translateX(-50%) scale(0.95);
				box-shadow: 0 6rpx 16rpx rgba(255, 107, 53, 0.5);
			}
			
			.ai-icon {
				font-size: 32rpx;
				font-weight: bold;
				color: #ffffff;
				margin-bottom: 6rpx;
			}
			
			.ai-text {
				font-size: 22rpx;
				color: #ffffff;
				font-weight: 500;
			}
		}
		
		/* 附近景点按钮 */
		.nearby-spots-btn {
			position: absolute;
			bottom: 40rpx;
			right: 40rpx;
			width: 160rpx;
			height: 90rpx;
			background: linear-gradient(135deg, #1E88E5, #00ACC1);
			border-radius: 45rpx;
			display: flex;
			flex-direction: column;
			align-items: center;
			justify-content: center;
			box-shadow: 0 6rpx 18rpx rgba(30, 136, 229, 0.4);
			transition: all 0.3s ease;
			z-index: 100;
			border: 2rpx solid rgba(255, 255, 255, 0.2);
			
			&:active {
				transform: scale(0.95);
				box-shadow: 0 4rpx 14rpx rgba(30, 136, 229, 0.5);
			}
			
			.nearby-icon {
				font-size: 28rpx;
				margin-bottom: 4rpx;
			}
			
			.nearby-text {
				font-size: 20rpx;
			color: #ffffff;
				font-weight: 500;
				text-shadow: 0 1rpx 2rpx rgba(0, 0, 0, 0.2);
		}
	}
	
		/* 回到当前景点按钮 */
		.back-to-current-btn {
		position: absolute;
			bottom: 40rpx;
			right: 40rpx;
			width: 160rpx;
			height: 90rpx;
			background: linear-gradient(135deg, #4CAF50, #66BB6A);
			border-radius: 45rpx;
		display: flex;
			flex-direction: column;
		align-items: center;
		justify-content: center;
			box-shadow: 0 6rpx 18rpx rgba(76, 175, 80, 0.4);
			transition: all 0.3s ease;
			z-index: 100;
			border: 2rpx solid rgba(255, 255, 255, 0.2);
			animation: gentle-pulse 2s ease-in-out infinite;
			
			&:active {
				transform: scale(0.95);
				box-shadow: 0 4rpx 14rpx rgba(76, 175, 80, 0.5);
			}
			
			.back-icon {
				font-size: 28rpx;
				margin-bottom: 4rpx;
			}
			
			.back-text {
				font-size: 20rpx;
				color: #ffffff;
					font-weight: 500;
				text-shadow: 0 1rpx 2rpx rgba(0, 0, 0, 0.2);
			}
		}
		
		/* 注意：原有的信息面板样式已由新插件的信息窗体替代 */
		}
	
	/* 加载遮罩 */
	.loading-mask {
		position: absolute;
		top: 0;
		left: 0;
		right: 0;
		bottom: 0;
		background-color: rgba(255, 255, 255, 0.9);
		display: flex;
		align-items: center;
		justify-content: center;
		z-index: 1000;
		
		.loading-content {
			display: flex;
			flex-direction: column;
			align-items: center;
			
			.loading-spinner {
				width: 60rpx;
				height: 60rpx;
				border: 6rpx solid rgba(30, 136, 229, 0.2);
				border-top: 6rpx solid #1E88E5;
				border-radius: 50%;
				animation: spin 1s linear infinite;
				margin-bottom: 20rpx;
			}
			
			.loading-text {
				font-size: 28rpx;
				color: #1E88E5;
			}
		}
	}
	
	/* 动画 */
	@keyframes spin {
		0% { transform: rotate(0deg); }
		100% { transform: rotate(360deg); }
	}
	
	@keyframes float {
		0% { transform: translate(0, 0) rotate(0deg); }
		100% { transform: translate(-40rpx, -40rpx) rotate(360deg); }
	}
	
	/* 数字人悬浮窗样式 */
	.digital-human-float {
		position: fixed;
		top: 20%;
		right: 30rpx;
		width: 600rpx;
		height: 800rpx;
		background: #ffffff;
		border-radius: 20rpx;
		box-shadow: 0 8rpx 30rpx rgba(0, 0, 0, 0.15);
		z-index: 9999;
		overflow: hidden;
		transition: all 0.3s ease;
		
		&.minimized {
			height: 100rpx;
			
			.float-body {
				display: none;
			}
		}
		
		.float-header {
			background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
			height: 100rpx;
			display: flex;
			align-items: center;
			justify-content: space-between;
			padding: 0 30rpx;
			
			.float-title {
				color: #ffffff;
				font-size: 28rpx;
				font-weight: bold;
			}
			
			.float-controls {
				display: flex;
				gap: 20rpx;
				
				.control-btn {
					width: 60rpx;
					height: 60rpx;
					border-radius: 50%;
					background: rgba(255, 255, 255, 0.2);
					display: flex;
					align-items: center;
					justify-content: center;
					transition: all 0.3s ease;
					
					&:active {
						transform: scale(0.9);
						background: rgba(255, 255, 255, 0.3);
					}
				}
			}
		}
		
		.float-body {
			height: calc(100% - 100rpx);
			position: relative;
			
			.digital-human-status {
				position: absolute;
				top: 0;
				left: 0;
				right: 0;
				bottom: 0;
				display: flex;
				align-items: center;
				justify-content: center;
				background: #f8f9fa;
				z-index: 10;
				
				.status-loading {
					display: flex;
					flex-direction: column;
					align-items: center;
					
					.status-spinner {
						width: 80rpx;
						height: 80rpx;
						border: 6rpx solid rgba(102, 126, 234, 0.2);
						border-top: 6rpx solid #667eea;
						border-radius: 50%;
						animation: spin 1s linear infinite;
						margin-bottom: 30rpx;
					}
					
					.status-text {
						color: #667eea;
						font-size: 26rpx;
					}
				}
			}
			
			.digital-human-webview {
				width: 100%;
				height: 100%;
				border: none;
			}
		}
	}
	

	

	

	
	/* 状态指示器闪烁动画 */
	@keyframes blink {
		0%, 50% {
			opacity: 1;
		}
		51%, 100% {
			opacity: 0.3;
		}
	}
	
	/* 轻柔脉冲动画 */
	@keyframes gentle-pulse {
		0%, 100% {
			transform: scale(1);
			box-shadow: 0 6rpx 18rpx rgba(76, 175, 80, 0.4);
		}
		50% {
			transform: scale(1.02);
			box-shadow: 0 8rpx 22rpx rgba(76, 175, 80, 0.5);
		}
	}
	
	/* iframe容器样式 */
	.iframe-container {
		position: fixed;
		z-index: 999999;
		bottom: 210rpx;
		right: 120rpx;
		width: 300rpx;
		height: 500rpx;
	}
	
	/* iframe关闭按钮样式 */
	.iframe-close-btn {
		position: absolute;
		top: -50rpx;
		right: -50rpx;
		width: 40rpx;
		height: 40rpx;
		background: linear-gradient(135deg, #ff4757, #ff3742);
		border-radius: 50%;
		display: flex;
		align-items: center;
		justify-content: center;
		box-shadow: 0 4rpx 12rpx rgba(255, 71, 87, 0.4);
		z-index: 10;
		transition: all 0.3s ease;
		border: 2rpx solid rgba(255, 255, 255, 0.3);
		
		&:active {
			transform: scale(0.9);
			box-shadow: 0 2rpx 8rpx rgba(255, 71, 87, 0.6);
		}
		
		&:hover {
			transform: scale(1.1);
			box-shadow: 0 6rpx 16rpx rgba(255, 71, 87, 0.5);
		}
	}
	
	/* 注意：信息窗体样式现在通过内联方式注入到HTML中 */
</style>
