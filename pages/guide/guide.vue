<template>
	<view class="guide-container">
		<!-- 顶部导航栏 - 改进渐变和阴影效果 -->
		<view class="header" :style="{ paddingTop: statusBarHeight + 'px' }">
			<view class="back-btn" @tap="goBack">
				<uni-icons type="left" size="22" color="#FFFFFF"></uni-icons>
			</view>
			<text class="title">景点导览</text>
			<view class="header-decoration"></view>
		</view>

		<!-- 搜索栏 - 添加动画效果 -->
		<view class="search-section">
			<view class="search-box" :class="{ 'search-active': searchActive }">
				<uni-icons type="search" size="20" color="#666"></uni-icons>
				<input 
					type="text" 
					v-model="searchKeyword" 
					placeholder="搜索感兴趣的景点..." 
					@input="handleSearch"
					@focus="searchActive = true"
					@blur="searchActive = false"
				/>
				<uni-icons v-if="searchKeyword" type="clear" size="18" color="#999" @click="clearSearch"></uni-icons>
			</view>
			<!-- AI助手入口按钮 -->
			<view class="ai-assistant-btn" @tap="openAIAssistant">
				<image src="/static/ai/xiaoyo.png" mode="aspectFit" class="ai-avatar"></image>
			</view>
		</view>

		<!-- 分类筛选 - 增加视觉效果和滑动流畅度 -->
		<scroll-view 
			class="category-scroll" 
			scroll-x="true"
			:show-scrollbar="false"
			:scroll-with-animation="true"
			@touchmove.stop="() => {}"
		>
			<view class="category-list">
				<view 
					v-for="(item, index) in categories" 
					:key="index"
					:class="['category-item', { active: currentCategory === item.id }]"
					@tap="selectCategory(item.id)"
				>
					<text>{{ item.name }}</text>
					<view v-if="currentCategory === item.id" class="category-indicator"></view>
				</view>
			</view>
		</scroll-view>

		<!-- 景点列表 - 添加卡片动效和布局优化 -->
		<scroll-view 
			class="spots-scroll" 
			scroll-y="true" 
			@scrolltolower="loadMore"
			refresher-enabled
			:refresher-triggered="isRefreshing"
			@refresherrefresh="onRefresh"
			:scroll-anchoring="true"
			@touchmove.stop.prevent="() => {}"
		>
			<!-- 骨架屏 -->
			<view v-if="isLoading && spots.length === 0" class="skeleton-container">
				<view class="skeleton-card" v-for="i in 3" :key="i">
					<view class="skeleton-image"></view>
					<view class="skeleton-content">
						<view class="skeleton-title"></view>
						<view class="skeleton-desc"></view>
						<view class="skeleton-meta"></view>
					</view>
				</view>
			</view>
			
			<view class="spots-list" @touchmove.stop="() => {}" v-else>
				<view 
					v-for="(spot, index) in filteredSpots" 
					:key="index"
					class="spot-item"
					:style="{ animationDelay: `${index * 0.05}s` }"
					@tap="navigateToDetail(spot.id)"
				>
					<image :src="getImageUrl(spot.imageUrl)" mode="aspectFill" class="spot-image" @error="imageLoadError(spot)"></image>
					<view class="spot-tag" v-if="spot.isFeatured === 1">HOT</view>
					<view class="category-badge" v-if="spot.categoryId > 0" :class="getCategoryColorClass(spot.categoryId)">{{ getCategoryName(spot.categoryId) }}</view>
					<view class="spot-info">
						<text class="spot-name">{{ spot.name }}</text>
						<text class="spot-desc">{{ spot.description }}</text>
						<view class="spot-meta">
							<view class="spot-rating">
								<uni-icons type="star-filled" size="14" color="#FFB800"></uni-icons>
								<text>{{ formatRating(spot.rating) }}</text>
							</view>
							<view class="spot-distance">
								<uni-icons type="location" size="14" color="#666"></uni-icons>
								<text>{{ calculateDistance(userLocation.latitude, userLocation.longitude, spot.latitude, spot.longitude) }}</text>
							</view>
							<view class="spot-view-btn">查看详情</view>
						</view>
					</view>
				</view>
				
				<view v-if="filteredSpots.length === 0 && !isLoading" class="empty-tip">
					<image src="/static/empty.png" mode="aspectFit"></image>
					<text>暂无景点数据</text>
					<view class="empty-action" @tap="resetFilters">重置筛选</view>
				</view>
			</view>
			<uni-load-more :status="loadMoreStatus"></uni-load-more>
		</scroll-view>
		
		<!-- 返回顶部按钮 -->
		<view class="back-to-top" v-if="showBackToTop" @tap="scrollToTop">
			<uni-icons type="top" size="20" color="#FFF"></uni-icons>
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
	
	export default {
		data() {
			return {
				statusBarHeight: 0,
				searchKeyword: '',
				currentCategory: 0,
				isRefreshing: false,
				isLoading: false,
				loadMoreStatus: 'more',
				page: 1,
				pageSize: 10,
				total: 0,
				baseURL: 'http://192.168.194.9:8080',
				categories: [
					{ id: 0, name: '全部' }
				],
				spots: [],
				// 新增变量
				searchActive: false,
				showBackToTop: false,
				scrollTop: 0,
				// 添加位置相关变量
				userLocation: {
					latitude: 35.461583,
					longitude: 119.541305
				},
				hasLocation: false,
				// AI助手相关
				showAIModal: false, // 控制AI助手模态框显示
				aiAssistantUrl: 'https://www.zwolno.icu/174766490011645/apps/174772464740127?spm=a2ty02.30276013.0.0.714c74a1ydqZEA',
				aiWebviewLoading: true // AI助手webview加载状态
			}
		},
		computed: {
			filteredSpots() {
				if (!this.searchKeyword.trim()) {
					return this.spots;
				}
				return this.spots.filter(spot => {
					return spot.name.includes(this.searchKeyword) || 
						   (spot.description && spot.description.includes(this.searchKeyword));
				});
			}
		},
		onLoad() {
			// 获取状态栏高度
			this.statusBarHeight = uni.getSystemInfoSync().statusBarHeight;
			// 检查图片缓存
			imageCache.checkImageCache();
			// 获取用户位置
			this.getUserLocation();
			// 加载分类数据
			this.loadCategoryList();
			// 加载景点数据
			this.loadBuildingsData();
		},
		onPageScroll(e) {
			this.scrollTop = e.scrollTop;
			this.showBackToTop = e.scrollTop > 500;
		},

		// 监听返回键
		onBackPress() {
			// 如果AI助手模态框是打开状态，先关闭模态框
			if (this.showAIModal) {
				this.closeAIModal();
				return true; // 阻止默认返回行为
			}
			return false; // 允许默认返回行为
		},
		methods: {
			// 获取用户位置
			getUserLocation() {
				uni.getLocation({
					type: 'gcj02',
					success: (res) => {
						console.log('获取位置成功:', res);
						this.userLocation.latitude = res.latitude;
						this.userLocation.longitude = res.longitude;
						this.hasLocation = true;
					},
					fail: (err) => {
						console.error('获取位置失败:', err);
						// 使用默认位置
						this.userLocation = {
							latitude: 35.461583,
							longitude: 119.541305
						};
						this.hasLocation = false;
						uni.showToast({
							title: '未开启定位，使用默认位置',
							icon: 'none',
							duration: 2000
						});
					}
				});
			},
			
			// 计算两点之间的距离（使用Haversine公式）
			calculateDistance(lat1, lon1, lat2, lon2) {
				if (!lat1 || !lon1 || !lat2 || !lon2) {
					return '未知';
				}
				
				const R = 6371; // 地球半径，单位km
				const dLat = this.deg2rad(lat2 - lat1);
				const dLon = this.deg2rad(lon2 - lon1);
				const a = 
					Math.sin(dLat/2) * Math.sin(dLat/2) +
					Math.cos(this.deg2rad(lat1)) * Math.cos(this.deg2rad(lat2)) * 
					Math.sin(dLon/2) * Math.sin(dLon/2);
				const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
				const distance = R * c; // 距离，单位km
				
				// 格式化距离显示
				if (distance < 1) {
					return (distance * 1000).toFixed(0) + 'm';
				} else {
					return distance.toFixed(1) + 'km';
				}
			},
			
			// 角度转弧度
			deg2rad(deg) {
				return deg * (Math.PI/180);
			},
			
			// 加载分类数据
			async loadCategoryList() {
				try {
					const res = await api.buildings.getCategoryList();
					
					if (res.code === 200 && res.data) {
						// 更新分类数据
						this.categories = res.data;
					} else {
						console.error('获取分类数据失败:', res.message);
					}
				} catch (error) {
					console.error('加载分类数据失败:', error);
				}
			},
			
			// 加载建筑数据
			async loadBuildingsData() {
				this.isLoading = true;
				
				try {
					// 构建请求参数
					const params = {
						page: this.page,
						page_size: this.pageSize
					};
					
					// 如果选择了特定分类，添加分类筛选
					if (this.currentCategory !== 0) {
						params.category = this.currentCategory;
					}
					
					// 使用buildings API替代user API
					const res = await api.buildings.getBuildingList(params);
					
					console.log('建筑数据响应:', res);
					
					if (res.code === 200 && res.data) {
						// 获取建筑列表数据
						const buildingsData = res.data.buildings || res.data;
						
						// 如果是第一页，替换数据；否则追加数据
						if (this.page === 1) {
							this.spots = buildingsData.map(building => ({
								id: building.id,
								name: building.name,
								description: building.description,
								imageUrl: building.image,
								location: building.location,
								longitude: building.longitude,
								latitude: building.latitude,
								arModel: building.arModel,
								categoryId: building.categoryId || 0,
								isFeatured: building.isFeatured || 0,
								rating: building.rating || 4.5
							}));
						} else {
							const newSpots = buildingsData.map(building => ({
								id: building.id,
								name: building.name,
								description: building.description,
								imageUrl: building.image,
								location: building.location,
								longitude: building.longitude,
								latitude: building.latitude,
								arModel: building.arModel,
								categoryId: building.categoryId || 0,
								isFeatured: building.isFeatured || 0,
								rating: building.rating || 4.5
							}));
							this.spots = [...this.spots, ...newSpots];
						}
						
						// 更新总数
						if (res.data.pagination && res.data.pagination.total !== undefined) {
							this.total = res.data.pagination.total;
						} else if (res.total !== undefined) {
							this.total = res.total;
						}
						
						// 判断是否还有更多数据
						this.loadMoreStatus = this.spots.length < this.total ? 'more' : 'noMore';
					} else {
						uni.showToast({
							title: res.message || '获取景点数据失败',
							icon: 'none'
						});
					}
				} catch (error) {
					console.error('加载景点数据失败:', error);
					uni.showToast({
						title: '网络请求失败，请重试',
						icon: 'none'
					});
				} finally {
					this.isLoading = false;
				}
			},
			
			// 获取图片URL
			getImageUrl(imageUrl) {
				return imageCache.getImageUrl(imageUrl, this.baseURL);
			},
			
			// 图片加载错误处理
			imageLoadError(item) {
				imageCache.handleImageError(item);
			},
			
			// 格式化评分，确保显示一位小数
			formatRating(rating) {
				return parseFloat(rating).toFixed(1);
			},
			
			goBack() {
				uni.navigateBack();
			},
			
			handleSearch(e) {
				this.searchKeyword = e.detail.value;
			},
			
			// 清除搜索
			clearSearch() {
				this.searchKeyword = '';
			},
			
			selectCategory(categoryId) {
				if (this.currentCategory === categoryId) return;
				
				this.currentCategory = categoryId;
				this.page = 1;
				this.spots = [];
				this.loadBuildingsData();
			},
			
			async loadMore() {
				if (this.loadMoreStatus !== 'more' || this.isLoading) return;
				
				this.loadMoreStatus = 'loading';
				this.page++;
				await this.loadBuildingsData();
			},
			
			async onRefresh() {
				this.isRefreshing = true;
				this.page = 1;
				await this.loadBuildingsData();
				this.isRefreshing = false;
			},
			
			navigateToDetail(spotId) {
				console.log('查看景点详情:', spotId);
				
				// 在跳转前增加浏览量
				api.buildings.increaseVisitCount(spotId)
					.then(res => {
						console.log('浏览量增加成功:', res);
					})
					.catch(err => {
						console.log('增加浏览量失败:', err);
						// 即使增加浏览量失败也要继续跳转
					});
				
				// 跳转到详情页 - 修改为指向index/heritage/detail
				uni.navigateTo({
					url: `/pages/index/heritage/detail?id=${spotId}`
				});
			},
			
			// 重置筛选
			resetFilters() {
				this.searchKeyword = '';
				this.currentCategory = 0;
				this.page = 1;
				this.spots = [];
				this.loadBuildingsData();
			},
			
			// 滚动到顶部
			scrollToTop() {
				uni.pageScrollTo({
					scrollTop: 0,
					duration: 300
				});
			},
			
			// 获取分类名称
			getCategoryName(categoryId) {
				const category = this.categories.find(item => item.id === categoryId);
				return category ? category.name : '';
			},
			
			// 获取分类颜色类
			getCategoryColorClass(categoryId) {
				// 根据分类类型返回特定颜色类
				// 从categories数组中查找分类名称
				const category = this.categories.find(item => item.id === categoryId);
				if (category) {
					const categoryName = category.name;
					
					// 根据分类名称匹配特定颜色
					if (categoryName.includes('山水风光')) {
						return 'category-color-3'; // 绿色 - 山水风光
					} else if (categoryName.includes('海') || categoryName.includes('滨') || categoryName.includes('水')) {
						return 'category-color-0'; // 蓝色 - 海滨景观
					} else if (categoryName.includes('寺') || categoryName.includes('庙') || categoryName.includes('宗教')) {
						return 'category-color-5'; // 棕色 - 宗教建筑
					} else if (categoryName.includes('博物') || categoryName.includes('历史')) {
						return 'category-color-1'; // 黄色 - 博物馆/历史遗迹
					} else if (categoryName.includes('公园') || categoryName.includes('自然')) {
						return 'category-color-3'; // 绿色 - 自然/公园
					} else if (categoryName.includes('文化') || categoryName.includes('艺术')) {
						return 'category-color-4'; // 紫色 - 文化艺术
					} else {
						return 'category-color-2'; // 青绿色 - 其他类型
					}
				}
				
				// 默认返回主色
				return 'category-color-0';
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
				
				// 提供用户选择：返回导览页或刷新AI助手
				uni.showActionSheet({
					itemList: ['返回景点导览', '刷新AI助手'],
					success: (res) => {
						if (res.tapIndex === 0) {
							// 返回景点导览页 - 关闭模态框
							this.closeAIModal();
							uni.showToast({
								title: '已返回景点导览',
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

<style lang="scss">
	.guide-container {
		min-height: 100vh;
		background-color: #F9FCFF;
		position: relative;

		.header {
			background: linear-gradient(135deg, #1E88E5, #3498DB);
			padding: 10px 20px;
			display: flex;
			align-items: center;
			height: 44px;
			position: relative;
			box-shadow: 0 4px 20px rgba(30, 136, 229, 0.25);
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
				position: relative;
				z-index: 1;
				text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
			}
			
			.header-decoration {
				position: absolute;
				bottom: -10px;
				left: 0;
				right: 0;
				height: 10px;
				background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 48" preserveAspectRatio="none"><path d="M0,48 L1440,48 L1440,0 C1296,32 1200,48 960,48 C720,48 480,32 240,16 C120,8 60,0 0,0 L0,48 Z" fill="%233498DB" /></svg>');
				background-size: cover;
				z-index: 0;
			}
		}

		.search-section {
			padding: 16px;
			background-color: #fff;
			margin-bottom: 1px;
			box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
			position: relative;
			z-index: 90;
			display: flex;
			align-items: center;
			gap: 12px;

			.search-box {
				background-color: #f5f5f5;
				border-radius: 20px;
				padding: 10px 15px;
				display: flex;
				align-items: center;
				gap: 10px;
				transition: all 0.3s ease;
				border: 1px solid transparent;
				flex: 1; // 搜索框占剩余空间
				
				&.search-active {
					border-color: rgba(30, 136, 229, 0.3);
					background-color: #fff;
					box-shadow: 0 2px 10px rgba(30, 136, 229, 0.1);
				}

				input {
					flex: 1;
					font-size: 15px;
					color: #333;
					height: 24px;
				}
			}

			.ai-assistant-btn {
				width: 40px;
				height: 40px;
				background: #ffffff;
				border-radius: 50%;
				display: flex;
				align-items: center;
				justify-content: center;
				box-shadow: 
					0 12px 28px rgba(0, 0, 0, 0.15),
					0 8px 20px rgba(0, 0, 0, 0.12),
					0 4px 12px rgba(0, 0, 0, 0.10),
					0 2px 6px rgba(0, 0, 0, 0.08),
					inset 0 1px 0 rgba(255, 255, 255, 0.9),
					inset 0 -1px 0 rgba(0, 0, 0, 0.04);
				transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
				border: 1px solid rgba(0, 0, 0, 0.04);
				flex-shrink: 0; // 防止按钮被压缩
				position: relative;
				overflow: hidden;
				
				// 微妙的光泽效果
				&::before {
					content: '';
					position: absolute;
					top: 0;
					left: 0;
					right: 0;
					bottom: 0;
					background: linear-gradient(135deg, rgba(255, 255, 255, 0.4) 0%, rgba(255, 255, 255, 0.1) 50%, transparent 100%);
					border-radius: 50%;
					pointer-events: none;
				}
				
				&:active {
					transform: translateY(2px) scale(0.96);
					box-shadow: 
						0 6px 16px rgba(0, 0, 0, 0.18),
						0 4px 10px rgba(0, 0, 0, 0.15),
						0 2px 6px rgba(0, 0, 0, 0.12),
						0 1px 3px rgba(0, 0, 0, 0.10),
						inset 0 1px 0 rgba(255, 255, 255, 0.8),
						inset 0 -2px 4px rgba(0, 0, 0, 0.08);
				}
				
				&:hover {
					box-shadow: 
						0 16px 32px rgba(0, 0, 0, 0.18),
						0 12px 24px rgba(0, 0, 0, 0.15),
						0 8px 16px rgba(0, 0, 0, 0.12),
						0 4px 8px rgba(0, 0, 0, 0.10),
						inset 0 1px 0 rgba(255, 255, 255, 0.95),
						inset 0 -1px 0 rgba(0, 0, 0, 0.03);
				}
				
				.ai-avatar {
					width: 40px;
					height: 40px;
					border-radius: 50%;
					z-index: 1;
					position: relative;
					filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.15));
				}
			}
		}

		.category-scroll {
			background-color: #fff;
			padding: 12px 0;
			white-space: nowrap;
			position: relative;
			z-index: 80;
			box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
			touch-action: pan-x;

			.category-list {
				padding: 0 16px;
				display: inline-flex;
				gap: 15px;

				.category-item {
					padding: 8px 16px;
					border-radius: 18px;
					font-size: 14px;
					color: #666;
					background-color: #F9FCFF;
					transition: all 0.3s;
					position: relative;
					-webkit-tap-highlight-color: transparent;
					display: flex;
					flex-direction: column;
					align-items: center;
					
					.category-indicator {
						position: absolute;
						bottom: -2px;
						width: 20px;
						height: 3px;
						background-color: #1E88E5;
						border-radius: 3px;
						animation: indicator-show 0.3s ease forwards;
					}

					&.active {
						background-color: rgba(30, 136, 229, 0.1);
						color: #1E88E5;
						font-weight: 600;
					}
					
					@keyframes indicator-show {
						from { width: 0; opacity: 0; }
						to { width: 20px; opacity: 1; }
					}
				}
			}
		}

		.spots-scroll {
			height: calc(100vh - 44px - var(--status-bar-height));
			background-color: #F9FCFF;
			position: relative;
			z-index: 1;
			
			.skeleton-container {
				padding: 16px;
				
				.skeleton-card {
					background-color: #fff;
					border-radius: 16px;
					margin-bottom: 20px;
					overflow: hidden;
					box-shadow: 0 4px 12px rgba(0,0,0,0.05);
					
					.skeleton-image {
						width: 100%;
						height: 180px;
						background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
						background-size: 200% 100%;
						animation: skeleton-loading 1.5s infinite;
					}
					
					.skeleton-content {
						padding: 16px;
						
						.skeleton-title {
							height: 20px;
							width: 60%;
							background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
							background-size: 200% 100%;
							animation: skeleton-loading 1.5s infinite;
							border-radius: 4px;
							margin-bottom: 10px;
						}
						
						.skeleton-desc {
							height: 14px;
							width: 90%;
							background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
							background-size: 200% 100%;
							animation: skeleton-loading 1.5s infinite;
							border-radius: 4px;
							margin-bottom: 6px;
						}
						
						.skeleton-meta {
							height: 14px;
							width: 40%;
							background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
							background-size: 200% 100%;
							animation: skeleton-loading 1.5s infinite;
							border-radius: 4px;
							margin-top: 12px;
						}
					}
				}
				
				@keyframes skeleton-loading {
					0% { background-position: 200% 0; }
					100% { background-position: -200% 0; }
				}
			}

			.spots-list {
				padding: 16px;

				.spot-item {
					background-color: #fff;
					border-radius: 16px;
					margin-bottom: 20px;
					overflow: hidden;
					box-shadow: 0 4px 15px rgba(0,0,0,0.08);
					transition: transform 0.3s ease, box-shadow 0.3s ease;
					position: relative;
					will-change: transform;
					animation: card-appear 0.5s ease forwards;
					opacity: 0;
					transform: translateY(20px);
					border: 1px solid rgba(30, 136, 229, 0.05);
					
					@keyframes card-appear {
						to {
							opacity: 1;
							transform: translateY(0);
						}
					}
					
					&:active {
						transform: scale(0.98);
						box-shadow: 0 2px 8px rgba(0,0,0,0.1);
					}

					.spot-image {
						width: 100%;
						height: 200px;
						position: relative;
						object-fit: cover;
						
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
					
					.spot-tag {
						position: absolute;
						top: 12px;
						right: 12px;
						background-color: #F44336;
						color: white;
						font-size: 12px;
						font-weight: bold;
						padding: 4px 8px;
						border-radius: 4px;
						box-shadow: 0 2px 5px rgba(0,0,0,0.2);
						z-index: 2;
					}

					.category-badge {
						position: absolute;
						top: 12px;
						left: 12px;
						background-color: #1E88E5;
						color: white;
						font-size: 12px;
						font-weight: bold;
						padding: 4px 8px;
						border-radius: 4px;
						box-shadow: 0 2px 5px rgba(0,0,0,0.2);
						z-index: 2;
						transition: all 0.3s ease;
					}
					
					// 颜色变体类
					.category-color-0 {
						background-color: #1E88E5; /* 湖蓝色 - 主色 */
					}
					
					.category-color-1 {
						background-color: #FFA000; /* 金黄色 - 辅助色 */
					}
					
					.category-color-2 {
						background-color: #00ACC1; /* 青绿色 - 强调色 */
					}
					
					.category-color-3 {
						background-color: #4CAF50; /* 绿色 */
					}
					
					.category-color-4 {
						background-color: #8668D1; /* 紫色 */
					}
					
					.category-color-5 {
						background-color: #795548; /* 棕色 - 宗教建筑 */
					}

					.spot-info {
						padding: 16px;
						position: relative;

						.spot-name {
							font-size: 18px;
							font-weight: bold;
							color: #333;
							margin-bottom: 8px;
							display: block;
						}

						.spot-desc {
							font-size: 14px;
							color: #666;
							margin-bottom: 16px;
							display: -webkit-box;
							-webkit-line-clamp: 2;
							line-clamp: 2;
							-webkit-box-orient: vertical;
							overflow: hidden;
							line-height: 1.5;
						}

						.spot-meta {
							display: flex;
							align-items: center;
							justify-content: space-between;

							.spot-rating, .spot-distance {
								display: flex;
								align-items: center;
								gap: 6px;
								font-size: 13px;
								color: #666;
							}
							
							.spot-rating {
								color: #FFA000;
								font-weight: 500;
							}
							
							.spot-view-btn {
								font-size: 13px;
								color: #1E88E5;
								background-color: rgba(30, 136, 229, 0.1);
								padding: 5px 10px;
								border-radius: 30px;
								font-weight: 500;
							}
						}
					}
				}
				
				.empty-tip {
					padding: 60px 0;
					display: flex;
					flex-direction: column;
					align-items: center;
					
					image {
						width: 150px;
						height: 150px;
						margin-bottom: 20px;
						opacity: 0.7;
					}
					
					text {
						color: #999;
						font-size: 16px;
						margin-bottom: 20px;
					}
					
					.empty-action {
						background-color: rgba(30, 136, 229, 0.1);
						color: #1E88E5;
						font-size: 14px;
						padding: 8px 20px;
						border-radius: 30px;
						font-weight: 500;
					}
				}
			}
		}
		
		.back-to-top {
			position: fixed;
			bottom: 30px;
			right: 20px;
			width: 50px;
			height: 50px;
			border-radius: 50%;
			background: linear-gradient(135deg, #1E88E5, #3498DB);
			display: flex;
			align-items: center;
			justify-content: center;
			box-shadow: 0 4px 12px rgba(30, 136, 229, 0.3);
			z-index: 99;
			opacity: 0;
			transform: translateY(20px);
			animation: fade-in 0.3s forwards;
			
			@keyframes fade-in {
				to {
					opacity: 1;
					transform: translateY(0);
				}
			}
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
	}
</style> 