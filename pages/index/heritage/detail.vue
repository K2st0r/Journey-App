<template>
	<view class="heritage-detail-page">
		<!-- 顶部图片区域 -->
		<view class="header-section">
			<image 
				class="header-image" 
				:src="headerImageSrc" 
				mode="aspectFill" 
				@error="handleHeaderImageError"
				@load="onHeaderImageLoad"
			></image>

			<view class="header-overlay"></view>
			
			<!-- 古建筑元素装饰 -->
			<view class="header-decoration">
				<view class="decoration-line"></view>
			</view>
			
			<!-- 顶部导航栏 -->
			<view class="top-toolbar" :style="{paddingTop: statusBarHeight + 'px'}">
				<view class="back-button" @tap="goBack">
					<text class="back-icon">〈</text>
					<text class="back-text">返回</text>
				</view>
				<view class="action-buttons">
					<view class="action-btn collect-btn" @tap="toggleCollect">
						<uni-icons :type="isCollected ? 'star-filled' : 'star'" size="24" :color="isCollected ? '#FFA000' : '#fff'"></uni-icons>
					</view>
					<view class="action-btn share-btn" @tap="shareHeritage">
						<uni-icons type="redo" size="24" color="#fff"></uni-icons>
					</view>
				</view>
			</view>
			
			<!-- 标题信息区域 -->
			<view class="header-info">
				<view class="header-category">{{getCategoryName(detail.category_id)}}</view>
				<view class="header-title">{{detail.name}}</view>
				<view class="header-period" v-if="detail.period">{{detail.period}}</view>
				<view class="header-location" @tap="viewLocation">
					<text class="location-icon">📍</text>
					<text class="location-text">{{detail.location}}</text>
				</view>
			</view>
			
			<!-- 波浪形装饰 -->
			<view class="header-wave"></view>
		</view>
		
		<!-- 内容区域 -->
		<scroll-view class="content-scroll" scroll-y="true" :bounces="false" enhanced>
			<!-- 描述卡片 -->
			<view class="content-card">
				<view class="section description-section">
					<view class="section-header">
						<view class="section-title">
							<view class="title-decoration"></view>
							<text>景点简介</text>
						</view>
					</view>
					<view class="section-content">
						<text class="description-text" :class="{'expanded': descExpanded}">{{detail.description}}</text>
						<view class="expand-btn" @tap="toggleDesc">
							<text>{{descExpanded ? '收起' : '展开'}}</text>
							<text class="expand-icon">{{descExpanded ? '↑' : '↓'}}</text>
						</view>
					</view>
				</view>
				
				<!-- 特点标签区域 -->
				<view class="section features-section" v-if="spotTags.length > 0">
					<view class="section-header">
						<view class="section-title">
							<view class="title-decoration"></view>
							<text>景点特点</text>
						</view>
					</view>
					<view class="features-tags">
						<view class="feature-tag" v-for="(tag, index) in spotTags" :key="index">{{tag}}</view>
					</view>
				</view>
				
				<!-- 图片区域 -->
				<view class="section gallery-section" v-if="galleryImages.length > 0">
					<view class="section-header">
						<view class="section-title">
							<view class="title-decoration"></view>
							<text>实景图集</text>
						</view>
						<view class="view-all" @tap="viewAllImages">
							<text>查看全部</text>
							<text class="arrow-icon">›</text>
						</view>
					</view>
					<view class="gallery-container">
						<swiper 
							class="card-swiper" 
							:indicator-dots="false"
							:autoplay="false"
							:duration="500"
							:previous-margin="'50rpx'"
							:next-margin="'50rpx'"
							:circular="true"
							@change="onGallerySwiperChange"
							ref="gallerySwiper"
						>
							<swiper-item v-for="(img, index) in galleryImages" :key="index" class="card-swiper-item">
								<view 
									class="card-item" 
									:class="{'card-active': currentGalleryIndex === index}"
									@tap="previewImage(index)"
								>
									<image :src="getImageUrl(img)" mode="aspectFill" class="card-image" @error="(e) => handleGalleryImageError(e, index)"></image>
									<view class="card-overlay"></view>
									<view class="card-content">
										<text class="card-title">{{index === 0 ? detail.name : '实景图 ' + index}}</text>
									</view>
								</view>
							</swiper-item>
						</swiper>
						
						<!-- 添加圆形指示器 -->
						<view class="gallery-indicators">
							<view 
								v-for="(img, index) in galleryImages" 
								:key="index" 
								class="indicator-dot"
								:class="{'active': currentGalleryIndex === index}"
								@tap="setGalleryIndex(index)"
							></view>
						</view>
					</view>
				</view>
				
				<!-- 相关推荐 -->
				<view class="section related-section" v-if="relatedItems.length > 0">
					<view class="section-header">
						<view class="section-title">
							<view class="title-decoration"></view>
							<text>相关景点</text>
						</view>
					</view>
					<view class="related-items">
						<view 
							class="related-item" 
							v-for="(item, index) in relatedItems" 
							:key="index"
							@tap="viewRelatedItem(item)"
						>
							<view class="item-image-container">
								<image :src="getImageUrl(item.image)" mode="aspectFill" @error="() => item.image = '/static/spot-default.png'"></image>
								<view class="item-overlay"></view>
							</view>
							<view class="item-info">
								<text class="item-name">{{item.name}}</text>
								<text class="item-period" v-if="item.period">{{item.period}}</text>
								<text class="item-category">{{getCategoryName(item.category_id)}}</text>
							</view>
						</view>
					</view>
				</view>
			</view>
			
			<!-- 底部安全区域 -->
			<view class="safe-area-bottom"></view>
		</scroll-view>
		
		<!-- 底部AR体验按钮 -->
		<view class="bottom-action">
			<view class="ar-button" @tap="viewAR">
				<text class="ar-icon">AI</text>
				<text class="ar-text">数字人导览此景点</text>
			</view>
		</view>
		
		<!-- 加载中状态 -->
		<view class="loading-mask" v-if="isLoading">
			<view class="loading-content">
				<view class="loading-spinner"></view>
				<text class="loading-text">加载中...</text>
			</view>
		</view>

		<!-- 添加分享面板 -->
		<view class="share-panel" v-if="showSharePanel" @tap.stop="closeSharePanel">
			<view class="share-content" @tap.stop>
				<view class="share-header">
					<text class="share-title">分享到</text>
					<view class="close-btn" @tap="closeSharePanel">
						<uni-icons type="closeempty" size="20" color="#333"></uni-icons>
					</view>
				</view>
				
				<view class="share-options">
					<view class="share-item" @tap="shareToWeChat('friend')">
						<view class="share-icon wechat">
							<image src="/static/share/wechat.png" mode="aspectFit"></image>
						</view>
						<text>微信好友</text>
					</view>
					<view class="share-item" @tap="shareToWeChat('timeline')">
						<view class="share-icon moments">
							<image src="/static/share/friend.png" mode="aspectFit"></image>
						</view>
						<text>朋友圈</text>
					</view>
					<view class="share-item" @tap="shareToQQ('friend')">
						<view class="share-icon qq">
							<image src="/static/share/QQ.png" mode="aspectFit"></image>
						</view>
						<text>QQ好友</text>
					</view>
					<view class="share-item" @tap="shareToQQ('zone')">
						<view class="share-icon qzone">
							<image src="/static/share/qzone.png" mode="aspectFit"></image>
						</view>
						<text>QQ空间</text>
					</view>
					<view class="share-item" @tap="generatePoster">
						<view class="share-icon poster">
							<image src="/static/share/post.png" mode="aspectFit"></image>
						</view>
						<text>生成海报</text>
					</view>
					<view class="share-item" @tap="copyLink">
						<view class="share-icon link">
							<image src="/static/share/link.png" mode="aspectFit"></image>
						</view>
						<text>复制链接</text>
					</view>
				</view>
				
				<view class="share-cancel" @tap="closeSharePanel">
					<text>取消</text>
				</view>
			</view>
		</view>

		<!-- 海报弹窗 -->
		<view class="poster-modal" v-if="showPoster" @tap.stop="closePoster">
			<view class="poster-content" @tap.stop>
				<view class="close-poster" @tap="closePoster">
					<uni-icons type="closeempty" size="24" color="#fff"></uni-icons>
				</view>
				<view class="poster-image">
					<image :src="posterUrl" mode="widthFix"></image>
				</view>
				<view class="poster-actions">
					<button class="save-btn" @tap="savePoster">保存到相册</button>
				</view>
			</view>
		</view>
	</view>
</template>

<script>
	import { heritageList } from './mock.js'
	import api from '@/api/index.js'
	import imageCache from '@/utils/imageCache.js'
	import uniIcons from '@/uni_modules/uni-icons/components/uni-icons/uni-icons.vue'
	
	export default {
		components: {
			uniIcons
		},
		data() {
			return {
				statusBarHeight: 20,
				heritageId: null,
				isLoading: true,
				descExpanded: false,
				isCollected: false,
				detail: {},
				relatedItems: [],
				galleryImages: [],
				spotTags: [],
				baseURL: 'http://192.168.194.9:8080',
				categories: [],
				showSharePanel: false,
				showPoster: false,
				posterUrl: '',
				currentGalleryIndex: 0,
				// 图片加载状态
				headerImageLoading: true,
				galleryImagesLoading: {},
				preloadedImages: new Set()
			};
		},
		computed: {
			// 头部图片源地址计算属性
			headerImageSrc() {
				// 如果detail对象为空或image为空，返回空
				if (!this.detail || !this.detail.image) {
					return '';
				}
				
				// 直接使用原图片URL
				let imageUrl = this.detail.image;
				
				// 如果是相对路径，拼接base URL
				if (imageUrl && !imageUrl.startsWith('http') && !imageUrl.startsWith('/static/')) {
					imageUrl = `${this.baseURL}${imageUrl}`;
				}
				
				return imageUrl;
			}
		},
		onLoad(option) {
			// 获取状态栏高度
			const systemInfo = uni.getSystemInfoSync();
			this.statusBarHeight = systemInfo.statusBarHeight;
			
			// 检查图片缓存
			imageCache.checkImageCache();
			
			// 加载分类列表
			this.loadCategoryList();
			
			// 获取传入的景点ID
			if (option && option.id) {
				// 保存原始ID字符串
				const originalId = option.id;
				// 尝试转换为数字
				this.heritageId = parseInt(option.id);
				
				// 如果转换失败（NaN），则使用原始ID
				if (isNaN(this.heritageId)) {
					this.heritageId = originalId;
				}
				
				this.fetchHeritageDetail();
				this.checkCollectionStatus();
			} else {
				uni.showToast({
					title: '参数无效',
					icon: 'none'
				});
				setTimeout(() => {
					uni.navigateBack();
				}, 1500);
			}
		},
		methods: {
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
			
			// 获取分类名称
			getCategoryName(categoryId) {
				if (!categoryId) {
					return '景点';
				}
				
				const category = this.categories.find(item => item.id === categoryId);
				
				// 如果没找到对应分类
				if (!category) {
					return '景点';
				}
				
				return category.name || '景点';
			},

			// 获取景点详情
			fetchHeritageDetail() {
				this.isLoading = true;
				
				// 尝试从API获取景点详情
				api.buildings.getBuildingDetail(this.heritageId)
					.then(res => {
						if (res && res.code === 200 && res.data) {
							// API获取成功
							const building = res.data;
							
							// 处理图片路径
							let imageUrl = building.image;
							if (imageUrl && !imageUrl.startsWith('http')) {
								imageUrl = `${this.baseURL}${imageUrl}`;
							}
							
							// 处理标签数据
							this.spotTags = [];
							if (building.tags) {
								try {
									// 如果tags是JSON字符串，则解析成数组
									if (typeof building.tags === 'string') {
										this.spotTags = JSON.parse(building.tags);
									} else if (Array.isArray(building.tags)) {
										this.spotTags = building.tags;
									}
								} catch (e) {
									console.error('解析tags失败:', e);
									this.spotTags = [building.tags]; // 当作单个标签处理
								}
							}
							
							// 添加默认标签
							if (this.spotTags.length === 0) {
								this.spotTags = ['可AR体验'];
								
								// 使用分类名称添加标签
								const categoryId = building.category_id || building.categoryId;
								if (categoryId) {
									const categoryName = this.getCategoryName(categoryId);
									if (categoryName && categoryName !== '景点') {
										this.spotTags.push(categoryName);
									}
								}
							}
							
							// 组装详情数据，使用category_id字段
							this.detail = {
								id: building.id,
								name: building.name || '未命名景点',
								category_id: building.category_id || building.categoryId,
								description: building.description || '暂无描述信息',
								period: building.period || '',
								location: building.location || '日照市',
								image: imageUrl || '/static/spot-default.png'
							};
							
							// 预加载头部图片
							if (this.detail.image) {
								this.preloadImages([this.detail.image]);
								this.headerImageLoading = false;
							}
							
							// 获取图集
							this.fetchGalleryImages(building);
							
							// 获取相关景点
							this.fetchRelatedSpots();
							
							this.isLoading = false;
						} else {
							// API获取失败，尝试从模拟数据获取
							this.fetchFromMockData();
						}
					})
					.catch(err => {
						console.error('获取景点详情失败:', err);
						// API请求失败，尝试从模拟数据获取
						this.fetchFromMockData();
					});
			},
			
			// 获取图集图片
			async fetchGalleryImages(buildingData) {
				try {
					// 初始化图集数组
					let images = [];
					
					// 确保主图添加到图集中
					if (this.detail.image) {
						images.push(this.detail.image);
					}
					
					// 尝试从buildingData获取图片数组
					if (buildingData.images) {
						// 如果images是字符串(JSON格式)，则解析它
						if (typeof buildingData.images === 'string') {
							try {
								const parsedImages = JSON.parse(buildingData.images);
								if (Array.isArray(parsedImages)) {
									images = [...images, ...parsedImages];
								}
							} catch (e) {
								console.error('解析图片数据失败:', e);
							}
						} else if (Array.isArray(buildingData.images)) {
							images = [...images, ...buildingData.images];
						}
					}
					
					// 如果没有足够的图片，尝试从API获取更多图片
					if (images.length < 2) {
						try {
							const res = await api.buildings.getBuildingGallery(this.heritageId);
							if (res && res.code === 200 && res.data && Array.isArray(res.data)) {
								const apiImages = res.data.map(img => {
									let imgUrl = img.url || img.image || img;
									// 处理相对路径
									if (typeof imgUrl === 'string' && !imgUrl.startsWith('http')) {
										imgUrl = `${this.baseURL}${imgUrl}`;
									}
									return imgUrl;
								});
								
								// 过滤有效图片并添加到图集
								const validImages = apiImages.filter(img => img && typeof img === 'string');
								if (validImages.length > 0) {
									images = [...images, ...validImages];
								}
							}
						} catch (error) {
							console.error('获取额外图集失败:', error);
						}
					}
					
					// 处理所有图片URL，确保完整路径
					images = images.map(img => {
						if (img && typeof img === 'string') {
							if (img.startsWith('http')) {
								return img;
							} else {
								return `${this.baseURL}${img}`;
							}
						}
						return '/static/spot-default.png';
					});
					
					// 去重
					images = [...new Set(images)];
					
					// 更新图集
					this.galleryImages = images;
					
					// 预加载图集图片
					this.$nextTick(() => {
						this.preloadGalleryImages();
					});
				} catch (error) {
					console.error('处理图集失败:', error);
					// 确保至少有一张图片
					if (!this.galleryImages.length) {
						this.galleryImages = [this.detail.image || '/static/spot-default.png'];
					}
				}
			},
			
			// 从模拟数据获取景点详情（备用方法）
			fetchFromMockData() {
				setTimeout(() => {
					let item;
					
					// 先尝试精确类型匹配
					item = heritageList.find(h => h.id === this.heritageId);
					
					// 如果没找到，尝试字符串比较
					if (!item) {
						item = heritageList.find(h => String(h.id) === String(this.heritageId));
					}
					
					// 如果仍然没找到，尝试数字比较
					if (!item) {
						const numericId = parseInt(this.heritageId);
						if (!isNaN(numericId)) {
							item = heritageList.find(h => {
								const hId = parseInt(h.id);
								return !isNaN(hId) && hId === numericId;
							});
						}
					}
					
					if (item) {
						this.detail = {...item};
						
						// 添加分类名称
						this.detail.category_name = item.category || '景点';
						
						// 处理标签
						this.spotTags = [];
						if (item.tags) {
							if (Array.isArray(item.tags)) {
								this.spotTags = item.tags;
							} else if (typeof item.tags === 'string') {
								try {
									this.spotTags = JSON.parse(item.tags);
								} catch (e) {
									this.spotTags = [item.tags];
								}
							}
						}
						
						// 如果没有标签，添加默认标签
						if (this.spotTags.length === 0) {
							this.spotTags = ['可AR体验'];
							if (item.category) {
								this.spotTags.push(item.category);
							}
							if (item.period) {
								this.spotTags.push(`建于${item.period}`);
							}
						}
						
						// 预加载头部图片
						if (this.detail.image) {
							this.preloadImages([this.detail.image]);
							this.headerImageLoading = false;
						}
						
						// 使用统一的方法获取图集
						// 为模拟数据添加images字段，以便fetchGalleryImages方法处理
						item.images = [
							item.image,
							'https://tse1-mm.cn.bing.net/th/id/OIP-C.92RfCiBBxLcASR6CJ0GdXgHaEb?w=282&h=180&c=7&r=0&o=5&pid=1.7',
							'https://tse2-mm.cn.bing.net/th/id/OIP-C.RR7H1OfckA28aB1uq0n6bQHaE8?w=227&h=180&c=7&r=0&o=5&pid=1.7',
							'https://tse3-mm.cn.bing.net/th/id/OIP-C.db3MOrsKiJHGp7dvizGrtAHaFj?w=232&h=180&c=7&r=0&o=5&pid=1.7'
						];
						this.fetchGalleryImages(item);
						
						// 获取相关景点
						this.fetchRelatedSpots();
						
						this.isLoading = false;
					} else {
						uni.showToast({
							title: '景点不存在',
							icon: 'none'
						});
						setTimeout(() => {
							uni.navigateBack();
						}, 1500);
					}
				}, 800);
			},
			
			// 返回按钮
			goBack() {
				uni.navigateBack();
			},
			
			// 切换描述展开状态
			toggleDesc() {
				this.descExpanded = !this.descExpanded;
			},
			
			// 检查收藏状态
			async checkCollectionStatus() {
				try {
					// 检查用户是否登录
					const token = uni.getStorageSync('token');
					if (!token) {
						this.isCollected = false;
						return;
					}
					
					// 调用API检查收藏状态，使用类型4表示景点
					const res = await api.favorites.checkFavoriteStatus(this.heritageId, 4);
					
					if (res.code === 200) {
						this.isCollected = res.data;
					}
				} catch (error) {
					console.error('检查收藏状态失败:', error);
					this.isCollected = false;
				}
			},

			// 切换收藏状态
			async toggleCollect() {
				// 检查用户是否登录
				const token = uni.getStorageSync('token');
				if (!token) {
					uni.showModal({
						title: '提示',
						content: '请先登录后再收藏',
						confirmText: '去登录',
						success: (res) => {
							if (res.confirm) {
								uni.navigateTo({
									url: '/pages/login/login'
								});
							}
						}
					});
					return;
				}
				
				uni.showLoading({
					title: this.isCollected ? '取消收藏中...' : '收藏中...'
				});
				
				try {
					// 根据当前收藏状态调用不同的API
					const apiCall = this.isCollected 
						? api.favorites.deleteFavorite(this.heritageId, 4) // 类型4表示景点
						: api.favorites.addFavorite(this.heritageId, 4);
					
					const res = await apiCall;
					uni.hideLoading();
					
					if (res.code === 200) {
						// 更新收藏状态
						this.isCollected = !this.isCollected;
						
						uni.showToast({
							title: this.isCollected ? '收藏成功' : '已取消收藏',
							icon: 'none'
						});
					} else {
						uni.showToast({
							title: res.message || '操作失败',
							icon: 'none'
						});
					}
				} catch (error) {
					uni.hideLoading();
					console.error('收藏操作失败:', error);
					uni.showToast({
						title: '网络请求失败',
						icon: 'none'
					});
				}
			},
			
			// 分享景点
			shareHeritage() {
				this.showSharePanel = true;
			},
			
			// 查看位置
			viewLocation() {
				uni.showToast({
					title: '位置查看功能开发中',
					icon: 'none'
				});
			},
			
			// 预览图片
			previewImage(index) {
				uni.previewImage({
					urls: this.galleryImages,
					current: index
				});
			},
			
			// 查看所有图片
			viewAllImages() {
				this.previewImage(0);
			},
			
			// AR查看体验
			viewAR() {
				// 构造跳转参数，传递当前景点信息
				const params = {
					id: this.heritageId,
					name: encodeURIComponent(this.detail.name || ''),
					category_id: this.detail.category_id || ''
				};
				
				// 构造URL参数字符串
				const queryString = Object.keys(params)
					.filter(key => params[key] !== '')
					.map(key => `${key}=${params[key]}`)
					.join('&');
				
				// 跳转到AR智能导览页面
				uni.navigateTo({
					url: `/pages/ARnav/ar-guide?${queryString}`,
					success: () => {
						console.log('跳转到AR智能导览页面成功，传递参数:', params);
					},
					fail: (err) => {
						console.error('跳转失败:', err);
						uni.showToast({
							title: '跳转失败，请重试',
							icon: 'none'
						});
					}
				});
			},
			
			// 获取分类ID的辅助函数
			getCategoryId(item) {
				// 处理可能的不同字段名称：category_id 或 categoryId
				return item.category_id || item.categoryId;
			},

			// 处理相关景点显示
			viewRelatedItem(item) {
				// 如果点击的是当前景点，不进行操作
				if (item.id === this.detail.id) {
					return;
				}
				
				// 增加浏览量
				api.buildings.increaseVisitCount(item.id)
					.then(res => {
						// 浏览量增加成功
					})
					.catch(err => {
						// 增加浏览量失败，不影响正常功能
					});
				
				uni.navigateTo({
					url: `./detail?id=${item.id}`
				});
			},

			// 获取相关景点
			async fetchRelatedSpots() {
				try {
					// 构建参数，获取同类别的景点
					const params = {
						page: 1,
						page_size: 6, // 获取更多数据，以便过滤后仍有足够数据
						category_id: this.detail.category_id
					};
					
					// 只有当category_id有效时才请求
					if (!this.detail.category_id) {
						return;
					}
					
					const res = await api.buildings.getBuildingList(params);
					
					if (res.code === 200 && res.data) {
						// 获取建筑列表数据
						let relatedData = res.data.buildings || [];
						
						// 确保是数组
						if (!Array.isArray(relatedData)) {
							relatedData = [];
						}
						
						// 过滤掉当前正在查看的景点
						this.relatedItems = relatedData
							.filter(item => item.id !== this.detail.id)
							.slice(0, 4) // 最多显示4个
							.map(item => {
								// 统一处理分类ID
								const categoryId = this.getCategoryId(item);
								
								return {
									id: item.id,
									name: item.name || '未命名景点',
									image: item.image || '/static/spot-default.png',
									period: item.period || '',
									category_id: categoryId
								};
							});
						
						// 预加载相关景点图片
						const relatedImages = this.relatedItems.map(item => item.image).filter(img => img);
						if (relatedImages.length > 0) {
							this.preloadImages(relatedImages);
						}
					} else {
						console.error('获取相关景点失败:', res.message);
					}
				} catch (error) {
					console.error('获取相关景点出错:', error);
				}
			},
			
			// 获取图片URL，处理相对路径
			getImageUrl(imageUrl) {
				// 如果图片URL为空或无效，直接返回默认图片
				if (!imageUrl || typeof imageUrl !== 'string') {
					return '/static/spot-default.png';
				}
				
				try {
					return imageCache.getImageUrl(imageUrl, this.baseURL);
				} catch (error) {
					console.error('获取图片URL失败:', imageUrl, error);
					return '/static/spot-default.png';
				}
			},

			// 头部图片加载成功处理
			onHeaderImageLoad() {
				this.headerImageLoading = false;
			},
			
			// 头部图片加载错误处理
			handleHeaderImageError() {
				// 保持原图片URL，不使用默认图片
				this.headerImageLoading = false;
			},
			
			// 图集图片加载错误处理
			handleGalleryImageError(e, index) {
				console.error('图集图片加载失败:', this.galleryImages[index]);
				// 避免重复设置默认图片
				if (this.galleryImages[index] !== '/static/spot-default.png') {
					this.$set(this.galleryImages, index, '/static/spot-default.png');
				}
				this.$set(this.galleryImagesLoading, index, false);
			},
			
			// 相关景点图片加载错误处理
			imageLoadError(item) {
				console.error('相关景点图片加载失败:', item.image);
				// 避免重复设置默认图片
				if (item.image !== '/static/spot-default.png') {
					item.image = '/static/spot-default.png';
				}
			},
			
			// 预加载图片
			preloadImages(imageUrls) {
				if (!Array.isArray(imageUrls)) return;
				
				imageUrls.forEach(url => {
					if (url && typeof url === 'string' && !this.preloadedImages.has(url)) {
						// 避免预加载本地静态图片
						if (!url.startsWith('/static/')) {
							// 使用缓存工具预加载
							this.getImageUrl(url);
							this.preloadedImages.add(url);
						}
					}
				});
			},
			
			// 批量预加载图集图片
			preloadGalleryImages() {
				if (this.galleryImages.length > 0) {
					// 初始化加载状态
					this.galleryImages.forEach((img, index) => {
						this.$set(this.galleryImagesLoading, index, true);
					});
					
					// 预加载所有图片
					this.preloadImages(this.galleryImages);
					
					// 模拟加载完成状态（实际项目中应该监听图片加载事件）
					setTimeout(() => {
						this.galleryImages.forEach((img, index) => {
							this.$set(this.galleryImagesLoading, index, false);
						});
					}, 2000);
				}
			},

			// 关闭分享面板
			closeSharePanel() {
				this.showSharePanel = false;
			},

					// 分享到微信
		shareToWeChat(scene) {
			// 构建分享参数
			const shareParams = {
				provider: 'weixin',
				scene: scene === 'timeline' ? 'WXSenceTimeline' : 'WXSceneSession',
				type: 0,
				title: this.detail.name,
				summary: this.detail.description.substring(0, 50) + '...',
				imageUrl: this.detail.image,
				href: `https://api.zwolno.icu/api/share.php?id=${this.heritageId}`,
				success: () => {
					this.closeSharePanel();
					uni.showToast({
						title: '分享成功',
						icon: 'success'
					});
				},
				fail: (err) => {
					console.error('分享失败:', err);
					uni.showToast({
						title: '分享失败',
						icon: 'none'
					});
				}
			};
			
			// 调用分享API
			uni.share(shareParams);
		},

			// 分享到QQ（待开发）
			shareToQQ(scene) {
				this.closeSharePanel();
				uni.showToast({
					title: scene === 'zone' ? 'QQ空间分享功能待开发' : 'QQ分享功能待开发',
					icon: 'none',
					duration: 2000
				});
			},

			// 生成海报
			async generatePoster() {
				uni.showLoading({
					title: '正在生成海报...'
				});
				
				try {
					// 这里应该调用后端API生成海报
					// 为简化演示，这里直接使用景点图片作为海报图片
					await new Promise(resolve => setTimeout(resolve, 1000)); // 模拟生成海报的延迟
					
					this.posterUrl = this.detail.image;
					this.closeSharePanel();
					this.showPoster = true;
					
				} catch (error) {
					console.error('生成海报失败:', error);
					uni.showToast({
						title: '生成海报失败',
						icon: 'none'
					});
				} finally {
					uni.hideLoading();
				}
			},

					// 复制链接
		copyLink() {
			const shareLink = `https://api.zwolno.icu/api/share.php?id=${this.heritageId}`;
			
			uni.setClipboardData({
				data: shareLink,
				success: () => {
					this.closeSharePanel();
					uni.showToast({
						title: '链接已复制',
						icon: 'success'
					});
				},
				fail: () => {
					uni.showToast({
						title: '复制失败',
						icon: 'none'
					});
				}
			});
		},

			// 保存海报到相册
			savePoster() {
				uni.showLoading({
					title: '正在保存...'
				});
				
				// 保存图片到相册
				uni.saveImageToPhotosAlbum({
					filePath: this.posterUrl,
					success: () => {
						uni.hideLoading();
						uni.showToast({
							title: '已保存到相册',
							icon: 'success'
						});
					},
					fail: (err) => {
						uni.hideLoading();
						console.error('保存失败:', err);
						
						// 如果是权限问题
						if (err.errMsg && err.errMsg.indexOf('auth deny') >= 0) {
							uni.showModal({
								title: '提示',
								content: '保存失败，请授权相册访问权限',
								confirmText: '去设置',
								success: (res) => {
									if (res.confirm) {
										uni.openSetting();
									}
								}
							});
						} else {
							uni.showToast({
								title: '保存失败',
								icon: 'none'
							});
						}
					}
				});
			},

			// 关闭海报弹窗
			closePoster() {
				this.showPoster = false;
			},

			// 轮播图变化事件处理
			onGallerySwiperChange(e) {
				this.currentGalleryIndex = e.detail.current;
			},

			// 设置轮播图索引
			setGalleryIndex(index) {
				this.currentGalleryIndex = index;
				// 获取swiper组件实例并切换到指定索引
				const swiperComponent = this.$refs.gallerySwiper;
				if (swiperComponent) {
					swiperComponent.current = index;
				}
			},
			

		}
	}
</script>

<style lang="scss">
.heritage-detail-page {
  position: relative;
  min-height: 100vh;
  background-color: #F9FCFF;
  font-family: "PingFang SC", "Hiragino Sans GB", "Microsoft YaHei", sans-serif;
}

/* 顶部图片区域 */
.header-section {
  position: relative;
  height: 500rpx;
  overflow: hidden;
}

.header-image {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.header-overlay {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: linear-gradient(to bottom, 
    rgba(0, 0, 0, 0.2), 
    rgba(0, 0, 0, 0.4) 70%, 
    rgba(0, 0, 0, 0.7) 100%);
}

/* 古建筑风格顶部装饰 */
.header-decoration {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 20rpx;
  z-index: 5;
  overflow: hidden;
}

.decoration-line {
  width: 100%;
  height: 15rpx;
  background-image: repeating-linear-gradient(90deg, 
    rgba(255,255,255,0.6) 0px, 
    rgba(255,255,255,0.6) 10px, 
    transparent 10px, 
    transparent 20px);
}

/* 顶部导航栏 */
.top-toolbar {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 90rpx;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 30rpx;
  z-index: 10;
}

.back-button {
  display: flex;
  align-items: center;
  height: 70rpx;
  padding: 0 20rpx;
  background-color: rgba(30, 136, 229, 0.3);
  border-radius: 35rpx;
  backdrop-filter: blur(5px);
  border: 1px solid rgba(255, 255, 255, 0.3);
  box-shadow: 0 4rpx 8rpx rgba(0, 0, 0, 0.1);
}

.back-icon {
  font-size: 40rpx;
  font-weight: bold;
  color: #fff;
  margin-right: 8rpx;
  text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
}

.back-text {
  font-size: 28rpx;
  color: #fff;
  text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
}

.action-buttons {
  display: flex;
  align-items: center;
}

.action-btn {
  width: 70rpx;
  height: 70rpx;
  border-radius: 35rpx;
  background-color: rgba(30, 136, 229, 0.3);
  display: flex;
  align-items: center;
  justify-content: center;
  margin-left: 20rpx;
  backdrop-filter: blur(5px);
  transition: all 0.3s ease;
  border: 1px solid rgba(255, 255, 255, 0.3);
  box-shadow: 0 4rpx 8rpx rgba(0, 0, 0, 0.1);
  
  &:active {
    transform: scale(0.9);
  }
}

.icon-star, .icon-share {
  font-size: 36rpx;
  color: #fff;
  transition: all 0.3s ease;
}

.icon-star.filled {
  color: #FFA000;
  animation: pulse 0.5s ease-in-out;
}

@keyframes pulse {
  0% { transform: scale(1); }
  50% { transform: scale(1.3); }
  100% { transform: scale(1); }
}

/* 标题信息区域 */
.header-info {
  position: absolute;
  left: 30rpx;
  right: 30rpx;
  bottom: 80rpx;
  z-index: 10;
}

.header-category {
  display: inline-block;
  font-size: 24rpx;
  color: #fff;
  background-color: rgba(30, 136, 229, 0.8);
  padding: 6rpx 20rpx;
  border-radius: 20rpx;
  margin-bottom: 15rpx;
}

.header-title {
  font-size: 48rpx;
  font-weight: bold;
  color: #fff;
  margin-bottom: 10rpx;
  text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
}

.header-period {
  font-size: 28rpx;
  color: rgba(255, 255, 255, 0.9);
  margin-bottom: 15rpx;
}

.header-location {
  display: flex;
  align-items: center;
  margin-top: 20rpx;
}

.location-icon {
  font-size: 28rpx;
  margin-right: 10rpx;
}

.location-text {
  font-size: 26rpx;
  color: rgba(255, 255, 255, 0.9);
}

/* 波浪形装饰 */
.header-wave {
  position: absolute;
  bottom: -2rpx;
  left: 0;
  right: 0;
  height: 40rpx;
  background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23F9FCFF" fill-opacity="1" d="M0,96L60,112C120,128,240,160,360,160C480,160,600,128,720,128C840,128,960,160,1080,176C1200,192,1320,192,1380,192L1440,192L1440,320L1380,320C1320,320,1200,320,1080,320C960,320,840,320,720,320C600,320,480,320,360,320C240,320,120,320,60,320L0,320Z"></path></svg>');
  background-size: cover;
  background-position: center;
  z-index: 5;
}

/* 内容区域 */
.content-scroll {
  position: relative;
  flex: 1;
  width: 100%;
  height: calc(100vh - 500rpx);
  z-index: 2;
}

.content-card {
  padding: 30rpx;
  padding-top: 0;
  background-color: #F9FCFF;
  position: relative;
  z-index: 3;
}

/* 区块通用样式 */
.section {
  margin-bottom: 40rpx;
  background-color: #fff;
  border-radius: 20rpx;
  padding: 30rpx;
  box-shadow: 0 4rpx 20rpx rgba(30, 136, 229, 0.08);
  position: relative;
  overflow: hidden;
  
  /* 背景纹理 */
  &::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-image: repeating-linear-gradient(45deg, 
      rgba(30, 136, 229, 0.02) 0px, 
      rgba(30, 136, 229, 0.02) 2px, 
      transparent 2px, 
      transparent 12px);
    opacity: 0.3;
    z-index: -1;
  }
}

.section-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 25rpx;
}

.section-title {
  display: flex;
  align-items: center;
  font-size: 32rpx;
  font-weight: bold;
  color: #1E88E5;
}

/* 使用不同颜色的标题装饰 */
.description-section .title-decoration {
  background-color: #1E88E5;
}

.features-section .title-decoration {
  background-color: #00ACC1;
}

.gallery-section .title-decoration {
  background-color: #FFA000;
}

.related-section .title-decoration {
  background: linear-gradient(to bottom, #1E88E5, #00ACC1);
}

.title-decoration {
  width: 8rpx;
  height: 30rpx;
  margin-right: 15rpx;
  border-radius: 4rpx;
}

.view-all {
  display: flex;
  align-items: center;
  font-size: 26rpx;
  color: #1E88E5;
}

.arrow-icon {
  margin-left: 5rpx;
  font-size: 26rpx;
}

/* 描述区块 */
.description-text {
  font-size: 28rpx;
  line-height: 1.7;
  color: #333;
  text-align: justify;
  display: -webkit-box;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 3;
  line-clamp: 3;
  overflow: hidden;
  transition: all 0.3s ease;
}

.description-text.expanded {
  -webkit-line-clamp: unset;
  line-clamp: unset;
  max-height: none;
}

.expand-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  margin-top: 20rpx;
  font-size: 26rpx;
  color: #1E88E5;
}

.expand-icon {
  margin-left: 10rpx;
}

/* 特点标签区域 */
.features-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 20rpx;
}

.feature-tag {
  font-size: 24rpx;
  padding: 10rpx 25rpx;
  border-radius: 30rpx;
  color: #1E88E5;
  background-color: rgba(30, 136, 229, 0.08);
  border: 1px solid rgba(30, 136, 229, 0.1);
}

.feature-tag:nth-child(3n+1) {
  color: #00ACC1;
  background-color: rgba(0, 172, 193, 0.08);
  border: 1px solid rgba(0, 172, 193, 0.1);
}

.feature-tag:nth-child(3n+2) {
  color: #FFA000;
  background-color: rgba(255, 160, 0, 0.08);
  border: 1px solid rgba(255, 160, 0, 0.1);
}

/* 图片区域 */
.gallery-container {
  position: relative;
  margin-top: 20rpx;
  margin-bottom: 20rpx;
  height: 380rpx;
}

.card-swiper {
  width: 100%;
  height: 100%;
}

.card-swiper-item {
  width: 100%;
  height: 100%;
  display: flex;
  justify-content: center;
  align-items: center;
  box-sizing: border-box;
  overflow: initial;
}

.card-item {
  width: 90%;
  height: 90%;
  border-radius: 15rpx;
  overflow: hidden;
  position: relative;
  box-shadow: 0 10rpx 20rpx rgba(0, 0, 0, 0.1);
  transform: scale(0.9);
  transition: all 0.4s ease;
  opacity: 0.8;
}

.card-active {
  width: 100%;
  height: 100%;
  transform: scale(1);
  opacity: 1;
  z-index: 10;
  box-shadow: 0 15rpx 30rpx rgba(30, 136, 229, 0.2);
}

.card-image {
  width: 100%;
  height: 100%;
  object-fit: cover;
  will-change: transform;
  transition: transform 0.6s ease;
}

.card-item:active .card-image {
  transform: scale(1.05);
}

.card-overlay {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: linear-gradient(to bottom, 
    rgba(0, 0, 0, 0) 50%, 
    rgba(0, 0, 0, 0.3) 80%, 
    rgba(0, 0, 0, 0.5) 100%);
  transition: all 0.3s ease;
}

.card-content {
  position: absolute;
  bottom: 0;
  left: 0;
  right: 0;
  padding: 20rpx;
  transform: translateY(5rpx);
  transition: transform 0.3s ease;
}

.card-active .card-content {
  transform: translateY(0);
}

.card-title {
  font-size: 28rpx;
  font-weight: bold;
  color: #fff;
  text-align: center;
  text-shadow: 0 2rpx 4rpx rgba(0, 0, 0, 0.5);
  opacity: 0;
  transform: translateY(10rpx);
  transition: all 0.4s ease;
}

.card-active .card-title {
  opacity: 1;
  transform: translateY(0);
}

/* 相关推荐 */
.related-items {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 20rpx;
}

.related-item {
  border-radius: 15rpx;
  overflow: hidden;
  background-color: #fff;
  box-shadow: 0 4rpx 12rpx rgba(30, 136, 229, 0.08);
  border-bottom: 3rpx solid transparent;
  transition: transform 0.2s ease;
}

.related-item:nth-child(4n+1) {
  border-bottom-color: #1E88E5;
}

.related-item:nth-child(4n+2) {
  border-bottom-color: #00ACC1;
}

.related-item:nth-child(4n+3) {
  border-bottom-color: #FFA000;
}

.related-item:nth-child(4n+4) {
  border-bottom-color: #4CAF50;
}

.related-item:active {
  transform: scale(0.98);
}

.item-image-container {
  height: 180rpx;
  position: relative;
  
  image {
    width: 100%;
    height: 100%;
    object-fit: cover;
  }
  
  .item-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(to bottom, transparent 70%, rgba(0, 0, 0, 0.4));
  }
}

.item-info {
  padding: 15rpx;
}

.item-name {
  font-size: 26rpx;
  font-weight: bold;
  color: #333;
  display: block;
  margin-bottom: 5rpx;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.item-period {
  font-size: 22rpx;
  color: #1E88E5;
}

.item-category {
  font-size: 20rpx;
  color: #666;
  background-color: rgba(30, 136, 229, 0.08);
  border-radius: 10rpx;
  padding: 2rpx 10rpx;
  margin-top: 8rpx;
  display: inline-block;
}

/* 底部安全区域 */
.safe-area-bottom {
  height: 120rpx;
}

/* 底部AR体验按钮 */
.bottom-action {
  position: fixed;
  left: 30rpx;
  right: 30rpx;
  bottom: 30rpx;
  z-index: 50;
}

.ar-button {
  height: 90rpx;
  border-radius: 45rpx;
  background: linear-gradient(135deg, #1E88E5 0%, #00ACC1 50%, #0277BD 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 8rpx 20rpx rgba(30, 136, 229, 0.3);
  position: relative;
  overflow: hidden;
}

.ar-button::after {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 50%;
  background: linear-gradient(to bottom, rgba(255, 255, 255, 0.3), transparent);
  border-radius: 45rpx 45rpx 0 0;
}

.ar-button::before {
  content: '';
  position: absolute;
  bottom: 0;
  left: 0;
  width: 100%;
  height: 6rpx;
  background: linear-gradient(to right, #FFA000, #FF6D00, #F57C00);
}

.ar-icon {
  font-size: 28rpx;
  font-weight: bold;
  color: #fff;
  margin-right: 15rpx;
  background-color: rgba(255, 255, 255, 0.25);
  padding: 5rpx 10rpx;
  border-radius: 10rpx;
  position: relative;
  z-index: 2;
  box-shadow: 0 2rpx 4rpx rgba(0, 0, 0, 0.1);
  text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
}

.ar-text {
  font-size: 30rpx;
  color: #fff;
  font-weight: bold;
  position: relative;
  z-index: 2;
  text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
  letter-spacing: 1rpx;
}

/* 添加按钮点击效果 */
@keyframes buttonPulse {
  0% { transform: scale(1); }
  50% { transform: scale(0.98); }
  100% { transform: scale(1); }
}

.ar-button:active {
  animation: buttonPulse 0.3s ease-in-out;
  background: linear-gradient(135deg, #0277BD 0%, #00ACC1 50%, #1E88E5 100%);
}

/* 加载中状态 */
.loading-mask {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: rgba(249, 252, 255, 0.9);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 100;
}

.loading-content {
  display: flex;
  flex-direction: column;
  align-items: center;
}

.loading-spinner {
  width: 70rpx;
  height: 70rpx;
  border: 4rpx solid rgba(30, 136, 229, 0.1);
  border-top-color: #1E88E5;
  border-right-color: #00ACC1;
  border-bottom-color: #FFA000;
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

.loading-text {
  font-size: 28rpx;
  color: #1E88E5;
  margin-top: 20rpx;
  background: linear-gradient(to right, #1E88E5, #00ACC1);
  -webkit-background-clip: text;
  background-clip: text;
  -webkit-text-fill-color: transparent;
  font-weight: bold;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

// 添加分享面板样式
.share-panel {
	position: fixed;
	top: 0;
	right: 0;
	bottom: 0;
	left: 0;
	background-color: rgba(0, 0, 0, 0.5);
	z-index: 999;
	display: flex;
	flex-direction: column;
	justify-content: flex-end;
	
	.share-content {
		background-color: #fff;
		border-radius: 24rpx 24rpx 0 0;
		padding-top: 30rpx;
		animation: slide-up 0.3s ease-out;
		
		.share-header {
			display: flex;
			justify-content: center;
			align-items: center;
			position: relative;
			padding: 0 30rpx 20rpx;
			
			.share-title {
				font-size: 32rpx;
				font-weight: 500;
				text-align: center;
			}
			
			.close-btn {
				position: absolute;
				right: 30rpx;
				top: 0;
				padding: 10rpx;
			}
		}
		
		.share-options {
			display: flex;
			flex-wrap: wrap;
			justify-content: space-around;
			padding: 30rpx 20rpx 50rpx;
			
			.share-item {
				width: 25%;
				display: flex;
				flex-direction: column;
				align-items: center;
				margin-bottom: 40rpx;
				
				.share-icon {
					width: 100rpx;
					height: 100rpx;
					border-radius: 20rpx;
					margin-bottom: 16rpx;
					display: flex;
					align-items: center;
					justify-content: center;
					background-color: #ffffff;
					box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.1);
					
					image {
						width: 70%;
						height: 70%;
					}
				}
				
				text {
					font-size: 24rpx;
					color: #333;
				}
			}
		}
		
		.share-cancel {
			height: 100rpx;
			display: flex;
			align-items: center;
			justify-content: center;
			font-size: 30rpx;
			color: #333;
			border-top: 1px solid #eee;
		}
	}
}

// 海报弹窗样式
.poster-modal {
	position: fixed;
	top: 0;
	right: 0;
	bottom: 0;
	left: 0;
	background-color: rgba(0, 0, 0, 0.8);
	z-index: 999;
	display: flex;
	flex-direction: column;
	align-items: center;
	justify-content: center;
	
	.poster-content {
		width: 80%;
		max-height: 90vh;
		position: relative;
		display: flex;
		flex-direction: column;
		align-items: center;
		
		.close-poster {
			position: absolute;
			right: -60rpx;
			top: -60rpx;
			padding: 20rpx;
		}
		
		.poster-image {
			width: 100%;
			background-color: #fff;
			border-radius: 16rpx;
			overflow: hidden;
			margin-bottom: 30rpx;
			
			image {
				width: 100%;
			}
		}
		
		.poster-actions {
			width: 100%;
			
			.save-btn {
				width: 100%;
				height: 80rpx;
				background: linear-gradient(135deg, #FF8F1F, #FA541C);
				color: #fff;
				border-radius: 40rpx;
				font-size: 30rpx;
				display: flex;
				align-items: center;
				justify-content: center;
				box-shadow: 0 4rpx 16rpx rgba(250, 84, 28, 0.4);
			}
		}
	}
}

@keyframes slide-up {
	from {
		transform: translateY(100%);
	}
	to {
		transform: translateY(0);
	}
}

/* 添加圆形指示器 */
.gallery-indicators {
  position: absolute;
  bottom: 20rpx;
  left: 0;
  right: 0;
  display: flex;
  justify-content: center;
  align-items: center;
}

.indicator-dot {
  width: 12rpx;
  height: 12rpx;
  border-radius: 50%;
  background-color: rgba(255, 255, 255, 0.5);
  margin: 0 4rpx;
  transition: all 0.3s ease;
}

.active {
  background-color: #fff;
}
</style>
