<template>
	<view class="heritage-detail-page">
		<!-- 顶部图片区域 -->
		<view class="header-section">
			<image class="header-image" :src="heritage.image" mode="aspectFill"></image>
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
				<view class="header-category">{{heritage.category_name || '文物景点'}}</view>
				<view class="header-title">{{heritage.name}}</view>
				<view class="header-period">{{heritage.period}}</view>
				<view class="header-location" @tap="openMap">
					<text class="location-icon">📍</text>
					<text class="location-text">{{heritage.location}}</text>
				</view>
			</view>
			
			<!-- 波浪形装饰 -->
			<view class="header-wave"></view>
		</view>
		
		<!-- 内容区域 -->
		<scroll-view class="content-scroll" scroll-y="true" :bounces="false" @scroll="handleScroll">
			<!-- 内容卡片 -->
			<view class="content-card">
				<!-- 描述卡片 -->
				<view class="section description-section">
					<view class="section-header">
						<view class="section-title">
							<view class="title-decoration"></view>
							<text>文物简介</text>
						</view>
					</view>
					<view class="section-content">
						<text class="description-text" :class="{'expanded': isExpanded}">{{heritage.description}}</text>
						<view class="expand-btn" @tap="toggleExpand">
							<text>{{isExpanded ? '收起' : '展开'}}</text>
							<text class="expand-icon">{{isExpanded ? '↑' : '↓'}}</text>
						</view>
					</view>
				</view>
				
				<!-- 特点标签区域 -->
				<view class="section features-section">
					<view class="section-header">
						<view class="section-title">
							<view class="title-decoration"></view>
							<text>文物特点</text>
						</view>
					</view>
					<view class="features-tags">
						<view class="feature-tag" v-for="(feature, idx) in features" :key="idx">
							{{feature.name}}
						</view>
						<view class="feature-tag">建于{{heritage.period}}</view>
						<view class="feature-tag">国家一级文物</view>
					</view>
				</view>
				
				<!-- 评分区域 -->
				<view class="section rating-section">
					<view class="section-header">
						<view class="section-title">
							<view class="title-decoration"></view>
							<text>文物评分</text>
						</view>
					</view>
					<view class="rating-container">
						<view class="rating-stars">
							<view class="star-row">
								<view v-for="i in 5" :key="i" class="star" :class="{ 'active': i <= Math.floor(rating) }"
									@tap="setRating(i)">★</view>
							</view>
							<text class="rating-value">{{rating.toFixed(1)}}</text>
						</view>
						<view class="rating-bars">
							<view class="rating-item" v-for="(item, idx) in ratingItems" :key="idx">
								<text class="rating-label">{{item.label}}</text>
								<view class="rating-bar-bg">
									<view class="rating-bar" :style="{ width: item.value * 20 + '%' }"></view>
								</view>
								<text class="rating-number">{{item.value.toFixed(1)}}</text>
							</view>
						</view>
					</view>
				</view>
				
				<!-- 相关文物 -->
				<view class="section related-section">
					<view class="section-header">
						<view class="section-title">
							<view class="title-decoration"></view>
							<text>相关文物</text>
						</view>
					</view>
					<view class="related-items">
						<template v-if="relatedHeritages && relatedHeritages.length > 0">
						<view class="related-item" v-for="(item, idx) in relatedHeritages" :key="idx"
							@tap="goToDetail(item.id)">
							<view class="item-image-container">
								<image :src="item.image" mode="aspectFill"></image>
								<view class="item-overlay"></view>
							</view>
							<view class="item-info">
								<text class="item-name">{{item.name}}</text>
									<text class="item-period">{{item.category_name || '同类文物'}}</text>
							</view>
							</view>
						</template>
						<view class="no-related-items" v-else>
							<text class="no-items-text">暂无相关文物</text>
						</view>
					</view>
				</view>
			</view>
			
			<!-- 底部安全区域 -->
			<view class="safe-area-bottom"></view>
		</scroll-view>
		
		<!-- 底部操作栏 -->
		<view class="bottom-action">
			<view class="action-button ar-button" @tap="openAR">
				<text class="action-icon">AR</text>
				<text class="action-text">体验</text>
			</view>
			<view class="action-button view3d-button" @tap="open3DView">
				<text class="action-icon">3D</text>
				<text class="action-text">观看</text>
			</view>
			<view class="action-button map-button" @tap="openMap">
				<text class="action-icon">🗺️</text>
				<text class="action-text">查看地图</text>
			</view>
		</view>
		
		<!-- 地图弹窗 -->
		<view class="map-popup" v-if="showMapPopup">
			<view class="map-container">
				<view class="map-header">
					<text class="map-title">{{heritage.name}}的位置</text>
					<view class="close-btn" @tap="closeMapPopup">
						<text class="close-icon">×</text>
					</view>
				</view>
				<map id="myMap" class="location-map" :latitude="mapLocation.latitude" :longitude="mapLocation.longitude"
					:markers="mapMarkers" scale="14" show-location type="amap" :style="{height: '100%'}"></map>
				<view class="map-footer">
					<text class="address">{{heritage.location}}</text>
					<button class="navigation-btn" @tap="openSystemMap">导航到此处</button>
				</view>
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
	import api from '@/api/index.js'
	import uniIcons from '@/uni_modules/uni-icons/components/uni-icons/uni-icons.vue'

	export default {
		components: {
			uniIcons
		},
		data() {
			return {
				statusBarHeight: 20,
				heritage: {},
				isCollected: false,
				isExpanded: false,
				showTooltip: false,
				currentSwiper: 0,
				scrollTop: 0,
				imageScale: 1,
				navbarOpacity: 0,
				navbarShadow: 'none',
				navbarBackground: 'transparent',
				navbarTitleOpacity: 0,
				rating: 4,
				backRipple: false,
				showSharePanel: false,
				galleryHeight: 550,
				isLoading: true,
				features: [],
				ratingItems: [
					{
						label: '历史价值',
						value: 4.5
					},
					{
						label: '艺术价值',
						value: 4.2
					},
					{
						label: '保存状况',
						value: 3.8
					}
				],
				showMapPopup: false,
				mapLocation: {
					latitude: 37.87059,
					longitude: 112.548879
				},
				mapMarkers: [],
				mapContext: null,
				relatedHeritages: [],
				apiError: null,
				showPoster: false,
				posterUrl: '',
				baseURL: 'http://192.168.194.9:8080'
			};
		},
		onLoad(option) {
			// 获取状态栏高度
            const systemInfo = uni.getSystemInfoSync();
            this.statusBarHeight = systemInfo.statusBarHeight;
            
			this.isLoading = true;
			
			const id = parseInt(option.id)
			this.loadHeritageDetail(id);
			
			// 检查收藏状态
			setTimeout(() => {
				this.checkCollectionStatus();
			}, 500);
		},
		onPageScroll(e) {
			this.scrollTop = e.scrollTop;
			// 根据滚动位置调整导航栏
			this.navbarOpacity = Math.min(1, e.scrollTop / 200);
			this.navbarTitleOpacity = Math.max(0, (e.scrollTop - 150) / 100);
			// 视差效果
			this.imageScale = 1 + (e.scrollTop * 0.001);
		},
		methods: {
			async loadHeritageDetail(id) {
				this.isLoading = true;
				try {
					// 调用API获取文物详情
					const response = await api.heritage.getHeritageDetail(id);
					console.log('文物详情数据:', response);
					
					if (response.code === 200 || response.code === 0) {
						// 获取文物详情和相关文物
						const heritageData = response.data?.heritage || {};
						const relatedHeritages = response.data?.related_heritages || [];
						
						// 处理图片URL
						heritageData.image = api.heritage.getImageUrl(heritageData.image);
						
						// 如果有images数组，处理其中的URL
						if (heritageData.images && Array.isArray(heritageData.images)) {
							heritageData.images = heritageData.images.map(img => api.heritage.getImageUrl(img));
						} else {
							// 如果没有images数组，创建一个只包含主图的数组
							heritageData.images = [heritageData.image];
						}
						
						// 处理tags字段作为特点
						if (heritageData.tags && Array.isArray(heritageData.tags)) {
							this.features = heritageData.tags.map(tag => ({
								name: tag
							}));
						} else {
							// 默认特点
							this.features = [
								{ name: '建筑风格独特' },
								{ name: '保存完好' },
								{ name: '历史价值高' }
							];
						}
						
						// 获取三个评分项
						const historicalValue = parseFloat(heritageData.historical_value) || 4.5;
						const artisticValue = parseFloat(heritageData.artistic_value) || 4.2;
						const preservationState = parseFloat(heritageData.preservation_state) || 3.8;
						
						// 计算综合评分 (三者的平均值，保留一位小数)
						this.rating = parseFloat(((historicalValue + artisticValue + preservationState) / 3).toFixed(1));
						
						// 更新评分项目
						this.ratingItems = [
							{
								label: '历史价值',
								value: historicalValue
							},
							{
								label: '艺术价值',
								value: artisticValue
							},
							{
								label: '保存状况',
								value: preservationState
							}
						];
						
						// 处理地理位置坐标
						if (heritageData.coordinates) {
							let coordinates = heritageData.coordinates;
							if (typeof coordinates === 'string') {
								try {
									coordinates = JSON.parse(coordinates);
								} catch (e) {
									console.error('解析坐标数据失败:', e);
								}
							}
							
							if (coordinates && coordinates.latitude && coordinates.longitude) {
								this.mapLocation = {
									latitude: parseFloat(coordinates.latitude),
									longitude: parseFloat(coordinates.longitude)
								};
							}
						}
						
						// 更新文物数据
						this.heritage = heritageData;
						
						// 获取同一分类的文物
						if (heritageData.category_id || heritageData.category_name) {
							await this.loadRelatedHeritages(heritageData.category_id || heritageData.category_name, id);
						} else {
							// 处理相关文物图片（如果API返回了related_heritages）
							if (relatedHeritages.length > 0) {
								this.relatedHeritages = relatedHeritages.map(item => ({
									...item,
									image: api.heritage.getImageUrl(item.image)
								}));
							}
						}
						
						// 设置地图标记
						this.setMapMarkers();
						
						// 增加浏览次数
						this.increaseViewCount(id);
						
					} else {
						throw new Error(response.message || '获取文物详情失败');
					}
				} catch (error) {
					console.error('加载文物详情失败:', error);
					this.apiError = error.message || '加载数据失败';
					uni.showToast({
						title: this.apiError,
						icon: 'none'
					});
				} finally {
					this.isLoading = false;
				}
			},
			
			// 加载同一分类的文物
			async loadRelatedHeritages(category, currentId) {
				try {
					// 调用API获取同一分类的文物列表
					const response = await api.heritage.getRelatedHeritages(category, currentId);
					console.log('同类文物数据:', response);
					
					if (response.code === 200 || response.code === 0) {
						const relatedHeritages = response.data || [];
						
						if (relatedHeritages.length > 0) {
							// 处理图片URL
							this.relatedHeritages = relatedHeritages.map(item => ({
								...item,
								image: api.heritage.getImageUrl(item.image)
							}));
							
							// 限制显示数量为最多4个
							if (this.relatedHeritages.length > 4) {
								this.relatedHeritages = this.relatedHeritages.slice(0, 4);
							}
						} else {
							console.log('没有找到同类的其他文物');
							this.relatedHeritages = [];
						}
					}
				} catch (error) {
					console.error('加载同类文物失败:', error);
					this.relatedHeritages = [];
				}
			},
			
			// 增加浏览次数
			async increaseViewCount(id) {
				try {
					// 这里可以调用增加浏览次数的API
					// await api.heritage.increaseViewCount(id);
					console.log('增加文物浏览次数:', id);
				} catch (error) {
					console.error('增加浏览次数失败:', error);
				}
			},
			
			// 检查是否为古建筑或革命遗产分类
			isArchitectureOrRevolutionHeritage() {
				if (!this.heritage.category_name) {
					return false;
				}
				
				const categoryName = this.heritage.category_name.trim();
				return categoryName === '古建筑' || categoryName === '革命遗产';
			},
			
			goBack() {
				this.backRipple = true;
				setTimeout(() => {
					this.backRipple = false;
					uni.navigateBack();
				}, 300);
			},
			
			// 检查收藏状态
			async checkCollectionStatus() {
				try {
					// 检查用户是否登录
					const token = uni.getStorageSync('token');
					if (!token) {
						console.log('用户未登录，无法检查收藏状态');
						this.isCollected = false;
						return;
					}
					
					// 调用API检查收藏状态，使用类型5表示文物
					const res = await api.favorites.checkFavoriteStatus(this.heritage.id, 5);
					console.log('文物收藏状态响应:', res);
					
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
					// 根据当前收藏状态调用不同的API，使用类型5表示文物
					const apiCall = this.isCollected 
						? api.favorites.deleteFavorite(this.heritage.id, 5)
						: api.favorites.addFavorite(this.heritage.id, 5);
					
					const res = await apiCall;
					uni.hideLoading();
					
					console.log('收藏操作响应:', res);
					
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
			
			// 分享文物
			shareHeritage() {
				this.showSharePanel = true;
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
					title: this.heritage.name,
					summary: this.heritage.description.substring(0, 50) + '...',
					imageUrl: this.heritage.image,
					href: `https://api.zwolno.icu/api/share.php?id=${this.heritage.id}&type=heritage`,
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
					
					this.posterUrl = this.heritage.image;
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
				const shareLink = `https://api.zwolno.icu/api/share.php?id=${this.heritage.id}&type=heritage`;
				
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
			
			toggleExpand() {
				this.isExpanded = !this.isExpanded;
				// 添加反馈提示
				uni.vibrateShort({
					success: function() {
						console.log('触感反馈成功');
					}
				});
			},
			
			goToDetail(id) {
				uni.redirectTo({
					url: `/pages/guide/detail?id=${id}`
				});
			},
			
			onSwiperChange(e) {
				this.currentSwiper = e.detail.current;
			},
			
			setRating(value) {
				this.rating = value;
				uni.showToast({
					title: `评分：${value.toFixed(1)}`,
					icon: 'none'
				});
				
				// 同时更新三个子评分项
				const newValue = parseFloat(value);
				this.ratingItems = this.ratingItems.map(item => ({
					...item,
					value: newValue
				}));
			},
			
			previewImage(url) {
				uni.previewImage({
					urls: this.heritage.images || [this.heritage.image],
					current: url
				});
			},
			
			open3DView() {
				// 检查是否为古建筑或革命遗产分类
				if (this.isArchitectureOrRevolutionHeritage()) {
					uni.showModal({
						title: '3D模型暂未开放',
						content: `抱歉，${this.heritage.category_name}类文物的3D模型功能暂时还未开放，敬请期待后续更新。`,
						showCancel: false,
						confirmText: '知道了'
					});
					return;
				}
				
				uni.showModal({
					title: '3D观览',
					content: '即将打开该文物的3D立体查看模式',
					confirmText: '确认',
					success: (res) => {
						if (res.confirm) {
							uni.showToast({
								title: '3D模型加载中...',
								icon: 'loading',
								duration: 2000
							});

							// 这里模拟加载3D模型的逻辑，实际应用中需要实现相应功能
							setTimeout(() => {
								// 实际应用中跳转到3D展示页面，传递文物ID和名称
								const encodedName = encodeURIComponent(this.heritage.name || '');
								uni.navigateTo({
									url: `./3d-view?id=${this.heritage.id}&name=${encodedName}`
								});
							}, 2000);
						}
					}
				});
			},
			
			openAR() {
				// 检查是否为古建筑或革命遗产分类
				if (this.isArchitectureOrRevolutionHeritage()) {
					uni.showModal({
						title: 'AR体验',
						content: `即将为您展示${this.heritage.category_name}相关的AR体验内容`,
						confirmText: '开始体验',
						confirmColor: '#8B4513',
						success: (res) => {
							if (res.confirm) {
								// 古建筑和革命遗产跳转到AR.vue页面
								uni.navigateTo({
									url: '/pages/AR/AR',
									success: () => {
										console.log('跳转到AR体验列表页面成功');
									},
									fail: (err) => {
										console.error('跳转失败:', err);
										uni.showToast({
											title: '跳转失败，请重试',
											icon: 'none'
										});
									}
								});
							}
						}
					});
				} else {
					// 其他分类文物使用原有的ARWebview逻辑
					uni.showModal({
						title: 'AR体验',
						content: '即将打开AR模式体验该文物，请确保有足够的空间并保持设备稳定',
						confirmText: '开始体验',
						confirmColor: '#8B4513',
						success: (res) => {
							if (res.confirm) {
								// 构建AR场景URL - 这里可以根据不同文物使用不同的AR场景
								const sceneId = 'P2237DGWJ5i5BIYMbBWBBL7a0m9ly86W';
								const arUrl = `https://www.kivicube.com/scenes/${sceneId}`;
								
								// 跳转到AR网页视图
								const arTitle = `${this.heritage.name} AR体验`;
								uni.navigateTo({
									url: '/pages/AR/ARWebview?url=' + encodeURIComponent(arUrl) + '&title=' + encodeURIComponent(arTitle),
									success: () => {
										console.log('跳转到AR页面成功');
									},
									fail: (err) => {
										console.error('跳转失败:', err);
										// 失败时直接打开外部链接
										plus.runtime.openURL(arUrl);
									}
								});
							}
						}
					});
				}
			},
			
			handleScroll(e) {
				this.scrollTop = e.detail.scrollTop;

				// Dynamic navbar styling based on scroll position
				if (this.scrollTop > 50) {
					// Calculate opacity based on scroll position (max 0.9)
					this.navbarOpacity = Math.min(0.9, (this.scrollTop - 50) / 150);
					this.navbarShadow = `0 4rpx 20rpx rgba(0, 0, 0, ${this.navbarOpacity * 0.2})`;
					this.navbarBackground = `rgba(255, 255, 255, ${this.navbarOpacity})`;
				} else {
					this.navbarOpacity = 0;
					this.navbarShadow = 'none';
					this.navbarBackground = 'transparent';
				}
			},
			
			openMap() {
				// 检查是否有位置信息
				if (!this.heritage.location) {
					uni.showToast({
						title: '暂无位置信息',
						icon: 'none'
					});
					return;
				}

				// 检查地图模块是否可用
				uni.getSystemInfo({
					success: (sysInfo) => {
						console.log('当前系统:', sysInfo.platform);
						console.log('当前SDK版本:', sysInfo.SDKVersion);

						// 弹出确认框
						uni.showModal({
							title: '地图导航',
							content: `是否打开地图查看"${this.heritage.name}"的位置？`,
							confirmText: '打开',
							cancelText: '应用内查看',
							success: (res) => {
								if (res.confirm) {
									// 打开系统地图
									try {
										this.openSystemMap();
									} catch (err) {
										console.error('打开地图出错:', err);
										uni.showToast({
											title: '地图打开失败',
											icon: 'none'
										});
										// 如果系统地图打开失败，显示应用内地图
										this.showMapPopup = true;
									}
								} else if (res.cancel) {
									// 显示应用内地图
									this.showMapPopup = true;
								}
							}
						});
					},
					fail: (err) => {
						console.error('获取系统信息失败:', err);
						// 直接显示应用内地图
						this.showMapPopup = true;
					}
				});
			},

			setMapMarkers() {
				// 设置地图标记
				this.mapMarkers = [{
					id: 1,
					latitude: this.mapLocation.latitude,
					longitude: this.mapLocation.longitude,
					title: this.heritage.name,
					iconPath: '/static/index/marker1.png', // 使用已有图标
					width: 32,
					height: 32,
					callout: {
						content: this.heritage.name,
						color: '#ffffff',
						fontSize: 14,
						borderRadius: 4,
						bgColor: '#8B4513',
						padding: 5,
						display: 'ALWAYS'
					}
				}];
			},

			openSystemMap() {
				// 打开系统地图
				uni.openLocation({
					latitude: this.mapLocation.latitude,
					longitude: this.mapLocation.longitude,
					name: this.heritage.name,
					address: this.heritage.location,
					success: () => {
						console.log('地图打开成功');
					},
					fail: (err) => {
						console.error('地图打开失败', err);
						uni.showToast({
							title: '地图打开失败',
							icon: 'none'
						});
						// 如果系统地图打开失败，显示应用内地图
						this.showMapPopup = true;
					}
				});
			},

			closeMapPopup() {
				// 简单地关闭地图弹窗，不执行其他导航操作
				this.showMapPopup = false;
				console.log('地图弹窗已关闭，停留在当前详情页');
				
				// 添加震动反馈
				uni.vibrateShort({
					success: function() {
						console.log('触感反馈成功');
					}
				});
			},

			onReady() {
				// 创建地图上下文对象
				this.mapContext = uni.createMapContext('myMap', this);
			}
		}
	}
</script>

<style lang="scss">
.heritage-detail-page {
  position: relative;
  min-height: 100vh;
  background-color: $uni-bg-color-grey; // 使用主题灰色背景
  font-family: "思源黑体", "Roboto", "PingFang SC", "Hiragino Sans GB", "Microsoft YaHei", sans-serif;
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
  transform: scale(1); // 添加转换以支持放大效果
  transition: transform 0.5s ease;
  
  &.zoomed {
    transform: scale(1.05);
  }
}

.header-overlay {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: linear-gradient(to bottom, 
    rgba(0, 0, 0, 0.2), 
    rgba(0, 0, 0, 0.5) 70%, 
    rgba(30, 136, 229, 0.6) 100%); // 底部融入主题蓝色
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
    rgba(255, 255, 255, 0.5) 0px, // 修改为透明白色条纹
    rgba(255, 255, 255, 0.5) 10px, 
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
  background-color: rgba(255, 255, 255, 0.25); // 改为透明白色背景
  border-radius: 35rpx;
  backdrop-filter: blur(5px);
  transition: all 0.3s ease;
  
  &:active {
    transform: scale(0.95);
    background-color: rgba(255, 255, 255, 0.4);
  }
}

.back-icon {
  font-size: 40rpx;
  font-weight: bold;
  color: #fff;
  margin-right: 8rpx;
}

.back-text {
  font-size: 28rpx;
  color: #fff;
}

.action-buttons {
  display: flex;
  align-items: center;
}

.action-btn {
  width: 70rpx;
  height: 70rpx;
  border-radius: 35rpx;
  background-color: rgba(255, 255, 255, 0.25); // 改为透明白色背景
  display: flex;
  align-items: center;
  justify-content: center;
  margin-left: 20rpx;
  backdrop-filter: blur(5px);
  transition: all 0.3s ease;
  
  &:active {
    transform: scale(0.95);
    background-color: rgba(255, 255, 255, 0.4);
  }
}

.icon-star, .icon-share {
  font-size: 36rpx;
  color: #fff;
}

.icon-star.filled {
  color: #FFA000; // 使用辅助色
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
  background-color: rgba(139, 69, 19, 0.8); // 修改为棕色背景
  padding: 6rpx 20rpx;
  border-radius: 20rpx;
  margin-bottom: 15rpx;
  letter-spacing: 2rpx;
}

.header-title {
  font-size: 48rpx;
  font-weight: bold;
  color: #fff;
  margin-bottom: 10rpx;
  text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
  letter-spacing: 2rpx;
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
  background-color: rgba(255, 255, 255, 0.2);
  padding: 10rpx 20rpx;
  border-radius: 30rpx;
  backdrop-filter: blur(5px);
  max-width: 70%;
  transition: all 0.3s ease;
  
  &:active {
    background-color: rgba(255, 255, 255, 0.3);
    transform: scale(0.98);
  }
}

.location-icon {
  font-size: 28rpx;
  margin-right: 10rpx;
}

.location-text {
  font-size: 26rpx;
  color: rgba(255, 255, 255, 0.9);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

/* 波浪形装饰 */
.header-wave {
  position: absolute;
  bottom: -2rpx;
  left: 0;
  right: 0;
  height: 40rpx;
  background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="1" d="M0,96L60,112C120,128,240,160,360,160C480,160,600,128,720,128C840,128,960,160,1080,176C1200,192,1320,192,1380,192L1440,192L1440,320L1380,320C1320,320,1200,320,1080,320C960,320,840,320,720,320C600,320,480,320,360,320C240,320,120,320,60,320L0,320Z"></path></svg>');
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
  background-color: #F9FCFF; // 使用主题背景色
  position: relative;
  z-index: 3;
}

/* 区块通用样式 */
.section {
  margin-bottom: 40rpx;
  background-color: #fff;
  border-radius: 20rpx;
  padding: 30rpx;
  box-shadow: 0 4rpx 20rpx rgba(0, 0, 0, 0.05);
  position: relative;
  overflow: hidden;
  transition: all 0.3s ease;
  
  &:active {
    transform: translateY(-2rpx);
    box-shadow: 0 8rpx 24rpx rgba(0, 0, 0, 0.08);
  }
  
  /* 背景纹理 */
  &::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-image: repeating-linear-gradient(45deg, 
      rgba(255, 255, 255, 0.05) 0px, // 修改为白色光晕
      rgba(255, 255, 255, 0.05) 2px, 
      transparent 2px, 
      transparent 12px);
    opacity: 0.4;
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
  color: #333333; // 使用主题文字颜色
}

.title-decoration {
  width: 8rpx;
  height: 30rpx;
  background-color: #1E88E5; // 使用主色
  margin-right: 15rpx;
  border-radius: 4rpx;
}

/* 描述区块 */
.description-text {
  font-size: 28rpx;
  line-height: 1.8;
  color: #333333; // 使用主题文字颜色
  text-align: justify;
  display: -webkit-box;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 3;
  line-clamp: 3;
  overflow: hidden;
  transition: all 0.3s ease;
  text-indent: 2em; // 添加首行缩进，增强文化感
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
  color: #1E88E5; // 使用主色
  transition: all 0.3s ease;
  
  &:active {
    transform: scale(0.95);
  }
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
  color: #ffffff;
  transition: all 0.3s ease;
  
  &:active {
    transform: scale(0.95);
    opacity: 0.9;
  }
  
  /* 使用不同的标签颜色 */
  &:nth-child(5n+1) {
    background-color: rgba(139, 69, 19, 0.75); // 棕色
    border: 1px solid rgba(139, 69, 19, 0.2);
  }
  
  &:nth-child(5n+2) {
    background-color: rgba(30, 136, 229, 0.75); // 蓝色
    border: 1px solid rgba(30, 136, 229, 0.2);
  }
  
  &:nth-child(5n+3) {
    background-color: rgba(255, 160, 0, 0.75); // 金色
    border: 1px solid rgba(255, 160, 0, 0.2);
  }
  
  &:nth-child(5n+4) {
    background-color: rgba(0, 172, 193, 0.75); // 青色
    border: 1px solid rgba(0, 172, 193, 0.2);
  }
  
  &:nth-child(5n) {
    background-color: rgba(121, 85, 72, 0.75); // 深棕色
    border: 1px solid rgba(121, 85, 72, 0.2);
  }
}

/* 评分区域 */
.rating-container {
  background-color: rgba(30, 136, 229, 0.05); // 使用主色浅背景
  border-radius: 16rpx;
  padding: 20rpx;
}

.rating-stars {
  display: flex;
  align-items: center;
  margin-bottom: 20rpx;
}

.star-row {
  display: flex;
  margin-right: 20rpx;
}

.star {
  font-size: 40rpx;
  color: #E1E1E1; // 更淡的灰色
  margin-right: 10rpx;
  transition: color 0.2s ease;
}

.star.active {
  color: #FFA000; // 使用辅助色
}

.rating-value {
  font-size: 36rpx;
  font-weight: bold;
  color: #333333; // 使用主题文字颜色
}

.rating-bars .rating-item {
  display: flex;
  align-items: center;
  margin-bottom: 15rpx;
}

.rating-label {
  width: 120rpx;
  font-size: 26rpx;
  color: #666666; // 使用主题次要文字颜色
}

.rating-bar-bg {
  flex: 1;
  height: 10rpx;
  background-color: #E1F5FE; // 使用主色浅背景
  border-radius: 5rpx;
  overflow: hidden;
  margin: 0 20rpx;
}

.rating-bar {
  height: 100%;
  background: linear-gradient(to right, #1E88E5, #00ACC1); // 从主色到强调色渐变
  border-radius: 5rpx;
  transition: width 0.5s ease-out;
}

.rating-number {
  font-size: 26rpx;
  color: #333333; // 使用主题文字颜色
}

/* 相关文物 */
.related-items {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 20rpx;
}

.related-item {
  border-radius: 15rpx;
  overflow: hidden;
  background-color: #fff;
  box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05);
  transition: all 0.3s ease;
  
  &:active {
    transform: translateY(-5rpx);
    box-shadow: 0 8rpx 16rpx rgba(30, 136, 229, 0.2); // 主色阴影
  }
}

.item-image-container {
  height: 180rpx;
  position: relative;
  
  image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
  }
  
  &:active image {
    transform: scale(1.05);
  }
  
  .item-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(to bottom, transparent 60%, rgba(30, 136, 229, 0.5)); // 使用主色
  }
}

.item-info {
  padding: 15rpx;
}

.item-name {
  font-size: 26rpx;
  font-weight: bold;
  color: #333333; // 使用主题文字颜色
  display: block;
  margin-bottom: 5rpx;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.item-period {
  font-size: 22rpx;
  color: #1E88E5; // 使用主色
}

/* 无相关文物提示 */
.no-related-items {
  width: 100%;
  height: 180rpx;
  display: flex;
  align-items: center;
  justify-content: center;
  background-color: rgba(30, 136, 229, 0.05); // 使用主色浅背景
  border-radius: 15rpx;
  border: 1px dashed rgba(30, 136, 229, 0.2); // 使用主色
}

.no-items-text {
  font-size: 28rpx;
  color: #1E88E5; // 使用主色
  opacity: 0.7;
}

/* 底部安全区域 */
.safe-area-bottom {
  height: 120rpx;
}

/* 底部操作按钮 */
.bottom-action {
  position: fixed;
  left: 30rpx;
  right: 30rpx;
  bottom: 30rpx;
  z-index: 50;
  display: flex;
  gap: 20rpx;
}

.action-button {
  flex: 1;
  height: 90rpx;
  border-radius: 45rpx;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 8rpx 20rpx rgba(30, 136, 229, 0.2); // 主色阴影
  transition: all 0.3s ease;
  
  &:active {
    transform: translateY(-2rpx);
    box-shadow: 0 10rpx 25rpx rgba(30, 136, 229, 0.3);
  }
}

.ar-button {
  background: linear-gradient(135deg, #1E88E5, #00ACC1); // 主色到强调色渐变
}

.view3d-button {
  background: linear-gradient(135deg, #00ACC1, #1E88E5); // 强调色到主色渐变
}

.map-button {
  background-color: rgba(255, 160, 0, 0.8); // 使用辅助色
}

.action-icon {
  font-size: 28rpx;
  font-weight: bold;
  color: #fff;
  margin-right: 10rpx;
  background-color: rgba(255, 255, 255, 0.2);
  padding: 5rpx 10rpx;
  border-radius: 10rpx;
}

.action-text {
  font-size: 28rpx;
  color: #fff;
  font-weight: bold;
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
  animation: fade-in 0.3s ease;
}

.map-container {
  width: 90%;
  height: 80%;
  background-color: #fff;
  border-radius: 20rpx;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  box-shadow: 0 10rpx 30rpx rgba(0, 0, 0, 0.2);
  animation: scale-in 0.3s ease;
}

.map-header {
  height: 110rpx;
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0 30rpx;
  border-bottom: 1rpx solid #E1F5FE;
  position: relative;
}

.map-title {
  font-size: 34rpx;
  font-weight: bold;
  color: #333333;
  max-width: 80%;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.close-btn {
  width: 70rpx;
  height: 70rpx;
  border-radius: 50%;
  background-color: rgba(255, 255, 255, 0.8);
  display: flex;
  justify-content: center;
  align-items: center;
  font-size: 34rpx;
  color: #1E88E5;
  transition: all 0.3s ease;
  box-shadow: 0 1rpx 6rpx rgba(0, 0, 0, 0.1);
  position: relative;
  border: none;
  
  &:active {
    transform: scale(0.9);
    background-color: #E1F5FE;
  }
  
  .close-icon {
    font-size: 40rpx;
    font-weight: bold;
    line-height: 40rpx;
  }
}

.location-map {
  flex: 1;
  width: 100%;
}

.map-footer {
  height: 150rpx;
  padding: 20rpx 30rpx;
  border-top: 1rpx solid #E1F5FE; // 使用主色浅背景
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}

.address {
  font-size: 28rpx;
  color: #666666; // 使用主题次要文字颜色
}

.navigation-btn {
  height: 80rpx;
  border-radius: 40rpx;
  background: linear-gradient(to right, #1E88E5, #00ACC1); // 主色到强调色渐变
  color: white;
  font-size: 28rpx;
  font-weight: 500;
  display: flex;
  justify-content: center;
  align-items: center;
  box-shadow: 0 4rpx 12rpx rgba(30, 136, 229, 0.2); // 主色阴影
  margin: 0;
  transition: all 0.3s ease;
  
  &:active {
    transform: translateY(-2rpx);
    box-shadow: 0 6rpx 16rpx rgba(30, 136, 229, 0.3);
  }
}

/* 加载中状态 */
.loading-mask {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: rgba(249, 252, 255, 0.9); // 使用主题背景色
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
  border: 4rpx solid rgba(30, 136, 229, 0.1); // 使用主色
  border-top-color: #1E88E5; // 使用主色
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

.loading-text {
  font-size: 28rpx;
  color: #1E88E5; // 使用主色
  margin-top: 20rpx;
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

/* 添加动画 */
@keyframes fade-in {
  0% { opacity: 0; }
  100% { opacity: 1; }
}

@keyframes scale-in {
  0% { transform: scale(0.9); opacity: 0; }
  100% { transform: scale(1); opacity: 1; }
}

@keyframes slide-up {
  0% { transform: translateY(100%); }
  100% { transform: translateY(0); }
}

/* 添加文化遗产独特元素 - 中国传统纹样 */
.section:before {
  content: '';
  position: absolute;
  top: 0;
  right: 0;
  width: 50rpx;
  height: 50rpx;
  background-image: url("data:image/svg+xml,%3Csvg width='50' height='50' viewBox='0 0 50 50' fill='none' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M25 0C35.3553 0 44.1972 7.04466 48.1769 17.0626C49.3688 20.5946 50 24.4017 50 28.3883C50 40.5028 40.604 50 28.6117 50C13.4 50 0 36.7503 0 21.7503C0 9.9325 9.76751 0 21.7503 0H25Z' fill='%231E88E5' fill-opacity='0.05'/%3E%3C/svg%3E");
  background-repeat: no-repeat;
  background-position: top right;
  opacity: 0.7;
}

.section:nth-child(odd):before {
  background-image: url("data:image/svg+xml,%3Csvg width='50' height='50' viewBox='0 0 50 50' fill='none' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M25 0C35.3553 0 44.1972 7.04466 48.1769 17.0626C49.3688 20.5946 50 24.4017 50 28.3883C50 40.5028 40.604 50 28.6117 50C13.4 50 0 36.7503 0 21.7503C0 9.9325 9.76751 0 21.7503 0H25Z' fill='%23FFA000' fill-opacity='0.05'/%3E%3C/svg%3E");
}

/* 添加厚重感设计元素 - 卷轴效果 */
.section {
  border-left: 4rpx solid rgba(255, 160, 0, 0.3); // 使用辅助色
  border-right: 4rpx solid rgba(255, 160, 0, 0.3); // 使用辅助色
}

.section::after {
  content: '';
  position: absolute;
  height: 15rpx;
  left: 10rpx;
  right: 10rpx;
  bottom: -5rpx;
  background-color: rgba(0, 0, 0, 0.03);
  border-radius: 50%;
  z-index: -2;
}

.description-section {
  /* 增强文化遗产描述的厚重感 */
  background-color: #FFFDF7; // 轻微米黄色背景
  border-top: 1rpx solid rgba(255, 160, 0, 0.1); // 辅助色细边框
  border-bottom: 1rpx solid rgba(255, 160, 0, 0.1); // 辅助色细边框
}
</style>