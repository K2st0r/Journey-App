<template>
	<view class="activity-detail">
		<!-- 顶部导航栏 -->
		<view class="nav-bar" :style="{ paddingTop: statusBarHeight + 'px' }">
			<view class="back-btn" @tap="goBack">
				<uni-icons type="left" size="22" color="#FFFFFF"></uni-icons>
			</view>
			<text class="title">活动详情</text>
			<view class="share-btn" @tap="handleShare">
				<uni-icons type="redo" size="22" color="#FFFFFF"></uni-icons>
			</view>
		</view>
		
		<!-- 活动图片轮播 -->
		<swiper class="banner-swiper" circular indicator-dots autoplay :interval="5000" :duration="500" indicator-active-color="#1E88E5" indicator-color="rgba(255, 255, 255, 0.6)">
			<swiper-item v-for="(img, index) in activityImages" :key="index">
				<image :src="getImageUrl(img)" mode="aspectFill" class="banner-image" @error="handleImageError(index)"></image>
			</swiper-item>
			<!-- 如果没有图片，显示默认图片 -->
			<swiper-item v-if="activityImages.length === 0">
				<image src="/static/activity-default.png" mode="aspectFill" class="banner-image"></image>
			</swiper-item>
		</swiper>
		
		<!-- 活动标题和信息 -->
		<view class="activity-info">
			<view class="activity-title">{{ activity.name }}</view>
			<view class="activity-tags">
				<view class="tag" v-for="(tag, index) in activityTags" :key="index">{{ tag }}</view>
			</view>
			<view class="info-row">
				<view class="info-icon">🕒</view>
				<view class="info-text">{{ activity.date_string }}</view>
			</view>
			<view class="info-row">
				<view class="info-icon">📍</view>
				<view class="info-text">{{ activity.address }}</view>
				<view class="navigate-btn" @tap="navigateToActivity">
					<uni-icons type="paperplane" size="16" color="#1E88E5"></uni-icons>
					<text>导航</text>
				</view>
			</view>
			<view class="info-row">
				<view class="info-icon">🏷️</view>
				<view class="info-text">
					<text v-if="activity.price > 0" class="price-text">¥{{ activity.price }}/人</text>
					<text v-else class="free-text">免费</text>
				</view>
			</view>
		</view>
		
		<!-- 活动详情内容 -->
		<view class="detail-section">
			<view class="section-title">活动详情</view>
			<rich-text :nodes="activity.description"></rich-text>
			
			<view class="section-divider"></view>
			
			<view class="section-title">活动亮点</view>
			<!-- 对象格式亮点 -->
			<view class="highlight-item" v-for="(highlight, index) in activityHighlights" :key="index" v-if="typeof highlight === 'object'">
				<view class="highlight-number">{{ index + 1 }}</view>
				<view class="highlight-content">
					<view class="highlight-title">{{ highlight.title }}</view>
					<view class="highlight-desc" v-if="highlight.description">{{ highlight.description }}</view>
				</view>
			</view>
			
			<!-- 字符串格式亮点备用显示方式，简单列表显示 -->
			<view class="highlight-item" v-for="(highlight, index) in activity.highlights" :key="'str-'+index" 
				v-if="Array.isArray(activity.highlights) && activityHighlights.length === 0 && typeof highlight === 'string'">
				<view class="highlight-number">{{ index + 1 }}</view>
				<view class="highlight-content">
					<view class="highlight-title">{{ highlight }}</view>
				</view>
			</view>
			
			<view class="section-divider"></view>
			
			<view class="section-title">注意事项</view>
			<view class="notice-list">
				<view class="notice-item" v-for="(notice, index) in activityNotices" :key="index">
					<text class="notice-dot">•</text>
					<text class="notice-text">{{ notice }}</text>
				</view>
			</view>
		</view>
		
		<!-- 文化背景 -->
		<view class="culture-section">
			<view class="section-title">文化背景</view>
			<view class="culture-content">
				<rich-text :nodes="activity.cultural_background"></rich-text>
			</view>
		</view>
		
		<!-- 相关推荐 -->
		<view class="related-section">
			<view class="section-title">相关推荐</view>
			<scroll-view class="related-scroll" scroll-x="true" show-scrollbar="false">
				<view class="related-item" v-for="(item, index) in relatedActivities" :key="index" @tap="viewActivityDetail(item.id)">
					<image class="related-image" :src="getImageUrl(item.cover_image || item.image)" mode="aspectFill" @error="handleRelatedImageError(index)"></image>
					<view class="related-name">{{ item.name }}</view>
					<view class="related-date">{{ item.date_string }}</view>
				</view>
			</scroll-view>
		</view>
		
		<!-- 底部按钮 -->
		<view class="bottom-actions">
			<view class="collect-btn" @tap="toggleCollect">
				<uni-icons :type="isCollected ? 'star-filled' : 'star'" size="20" :color="isCollected ? '#FFA000' : '#999'"></uni-icons>
				<text>收藏</text>
			</view>
			<button class="register-btn" @tap="registerActivity">立即报名</button>
		</view>
		
		<!-- 地图弹窗 -->
		<view class="map-popup" v-if="showMapPopup">
			<view class="map-container">
				<view class="map-header">
					<text class="map-title">{{ activity.name }}</text>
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
					<text class="address">{{ activity.address }}</text>
					<button class="navigation-btn" @tap="openSystemMap">导航到此处</button>
				</view>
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
import api from '@/api/index.js';
import imageCache from '@/utils/imageCache.js';

export default {
	data() {
		return {
			statusBarHeight: 0,
			id: null,
			isCollected: false,
			showMapPopup: false,
			showSharePanel: false,
			showPoster: false,
			posterUrl: '',
			mapLocation: {
				latitude: 37.87059,
				longitude: 112.548879
			},
			mapMarkers: [],
			activity: {
				id: 0,
				name: '',
				address: '',
				date_string: '',
				price: 0,
				description: '',
				cultural_background: '',
				latitude: 0,
				longitude: 0
			},
			activityImages: [],
			activityTags: [],
			activityHighlights: [],
			activityNotices: [],
			relatedActivities: [],
			baseURL: 'https://api.zwolno.icu' // 添加基础URL
		}
	},
	onLoad(options) {
		this.statusBarHeight = uni.getSystemInfoSync().statusBarHeight;
		
		// 检查图片缓存
		imageCache.checkImageCache();
		
		// 获取活动ID
		if (options.id) {
			this.id = options.id;
			// 加载活动详情
			this.loadActivityDetail();
			// 检查收藏状态
			this.checkFavoriteStatus();
		}
	},
	methods: {
		goBack() {
			uni.navigateBack();
		},
		
		// 加载活动详情
		loadActivityDetail() {
			uni.showLoading({
				title: '加载中...'
			});
			
			// 调用API获取活动详情
			api.activities.getActivityDetail(this.id)
				.then(res => {
					console.log('活动详情数据:', res);
					
					if (res.code === 200 && res.data) {
						// 检查数据结构，处理嵌套的情况
						const activityData = res.data.activity || res.data;
						
						// 打印原始图片数据，用于调试
						console.log('原始图片数据类型:', typeof activityData.images);
						console.log('原始图片数据:', activityData.images);
						console.log('原始封面图:', activityData.cover_image);
						
						// 设置活动数据
						this.activity = activityData;
						
						// 如果有相关活动数据，直接使用
						if (res.data.relatedActivities) {
							this.relatedActivities = res.data.relatedActivities;
							
							// 处理相关活动的图片URL
							this.relatedActivities.forEach(item => {
								// 使用getImageUrl方法会自动处理URL，无需额外处理
								// 只需确保cover_image和image字段存在
								if (!item.cover_image && !item.image) {
									item.cover_image = '/static/activity-default.png';
								}
							});
						}
						
						// 解析JSON字符串数据
						try {
							// 处理图片数组
							if (this.activity.images) {
								// 判断是否为字符串，如果是则尝试解析
								if (typeof this.activity.images === 'string') {
									try {
										// 尝试解析JSON字符串
										let parsedImages = JSON.parse(this.activity.images);
										console.log('解析后的图片数组:', parsedImages);
										this.activityImages = Array.isArray(parsedImages) ? parsedImages : [];
									} catch (e) {
										console.error('解析图片数据失败:', e);
										// 如果解析失败，可能是单个图片路径
										this.activityImages = [this.activity.images];
									}
								} else if (Array.isArray(this.activity.images)) {
									// 如果已经是数组，直接使用
									this.activityImages = this.activity.images;
								} else {
									// 其他情况，设为空数组
									this.activityImages = [];
								}
							} else {
								// 如果没有images字段，至少显示封面图
								this.activityImages = this.activity.cover_image ? [this.activity.cover_image] : [];
							}
							
							console.log('处理前的图片数组:', this.activityImages);
							
							// 添加图片URL前缀处理
							this.activityImages = this.activityImages.map(img => {
								if (img && typeof img === 'string') {
									// 过滤掉空值和非字符串值
									return img; // 使用getImageUrl方法会自动处理URL
								}
								return null; // 返回null以便后续过滤
							}).filter(img => img !== null); // 过滤掉null值
							
							console.log('处理后的图片数组:', this.activityImages);
							
							// 处理封面图URL
							if (this.activity.cover_image && typeof this.activity.cover_image === 'string') {
								// 如果activityImages中没有封面图，添加进去
								if (this.activityImages.length === 0 || !this.activityImages.includes(this.activity.cover_image)) {
									this.activityImages.unshift(this.activity.cover_image);
								}
							}
							
							// 确保至少有一个图片
							if (this.activityImages.length === 0) {
								this.activityImages = ['/static/activity-default.png'];
							}
							
							console.log('处理后的图片数组:', this.activityImages);
							
							// 处理标签数组
							if (this.activity.tags) {
								this.activityTags = typeof this.activity.tags === 'string' 
									? JSON.parse(this.activity.tags) 
									: this.activity.tags;
							} else {
								this.activityTags = [];
							}
							
							// 处理活动亮点 - 增强处理逻辑
							if (this.activity.highlights) {
								console.log('原始highlights数据:', this.activity.highlights);
								
								// 处理字符串数组格式的亮点数据
								if (Array.isArray(this.activity.highlights) && 
									this.activity.highlights.length > 0 && 
									typeof this.activity.highlights[0] === 'string') {
									// 字符串数组转换为对象数组
									this.activityHighlights = this.activity.highlights.map(item => ({
										title: item,
										description: '' // 如果只有标题没有描述，给一个空字符串
									}));
								}
								// 如果是字符串，先尝试解析
								else if (typeof this.activity.highlights === 'string') {
									try {
										const parsed = JSON.parse(this.activity.highlights);
										
										// 如果解析后是字符串数组，转换为对象数组
										if (Array.isArray(parsed) && 
											parsed.length > 0 && 
											typeof parsed[0] === 'string') {
											this.activityHighlights = parsed.map(item => ({
												title: item,
												description: ''
											}));
										} else {
											// 否则假设已经是正确格式
											this.activityHighlights = parsed;
										}
									} catch (e) {
										console.error('解析highlights字符串失败:', e);
										this.activityHighlights = [];
									}
								} 
								// 如果已经是对象数组，直接使用
								else if (Array.isArray(this.activity.highlights) &&
									this.activity.highlights.length > 0 &&
									typeof this.activity.highlights[0] === 'object') {
									this.activityHighlights = this.activity.highlights;
								}
								// 如果是对象，确保每个亮点有title和description
								else if (typeof this.activity.highlights === 'object') {
									this.activityHighlights = Object.keys(this.activity.highlights).map(key => {
										const item = this.activity.highlights[key];
										// 确保对象格式正确
										if (typeof item === 'object' && item !== null) {
											return {
												title: item.title || key,
												description: item.description || ''
											};
										}
										// 如果值是字符串，用键作为标题
										return {
											title: key,
											description: item || ''
										};
									});
								} else {
									this.activityHighlights = [];
								}
								
								console.log('处理后的highlights数据:', this.activityHighlights);
							} else {
								this.activityHighlights = [];
							}
							
							// 处理注意事项
							if (this.activity.notices) {
								this.activityNotices = typeof this.activity.notices === 'string' 
									? JSON.parse(this.activity.notices) 
									: this.activity.notices;
							} else {
								this.activityNotices = [];
							}
						} catch (error) {
							console.error('解析JSON数据失败:', error);
						}
				
				// 设置地图位置
				this.mapLocation = {
							latitude: parseFloat(this.activity.latitude) || 37.87059,
							longitude: parseFloat(this.activity.longitude) || 112.548879
				};
				
				// 设置地图标记
				this.mapMarkers = [{
					id: 1,
							latitude: this.mapLocation.latitude,
							longitude: this.mapLocation.longitude,
					title: this.activity.name,
					iconPath: this.getImageUrl('/static/index/marker1.png'),
					width: 32,
					height: 32,
					callout: {
						content: this.activity.name,
						color: '#ffffff',
						fontSize: 14,
						borderRadius: 4,
						bgColor: '#1E88E5',
						padding: 5,
						display: 'ALWAYS'
					}
				}];
				
						// 如果没有相关活动数据，加载相关推荐
						if (!res.data.relatedActivities) {
				this.loadRelatedActivities();
						}
					} else {
						uni.showToast({
							title: res.msg || '获取活动详情失败',
							icon: 'none'
						});
					}
				})
				.catch(err => {
					console.error('获取活动详情错误:', err);
					uni.showToast({
						title: '网络异常，请稍后重试',
						icon: 'none'
					});
				})
				.finally(() => {
				uni.hideLoading();
				});
		},
		
		// 加载相关推荐活动
		loadRelatedActivities() {
			// 根据当前活动的类型获取相关推荐
			const params = {
				page: 1,
				page_size: 5,
				type_id: this.activity.type_id || 0,
				exclude_id: this.id  // 排除当前活动
			};
			
			api.activities.getActivityList(params)
				.then(res => {
					if (res.code === 200 && res.data && res.data.list) {
						this.relatedActivities = res.data.list.slice(0, 4); // 最多显示4个相关活动
						
						// 处理相关活动的图片URL
						this.relatedActivities.forEach(item => {
							// 使用getImageUrl方法会自动处理URL，无需额外处理
							// 只需确保cover_image和image字段存在
							if (!item.cover_image && !item.image) {
								item.cover_image = '/static/activity-default.png';
							}
						});
					}
				})
				.catch(err => {
					console.error('获取相关活动失败:', err);
				});
		},
		
		// 查看相关活动详情
		viewActivityDetail(activityId) {
			if (activityId === this.id) return;
			
			uni.redirectTo({
				url: `/pages/culture/detail?id=${activityId}`
			});
		},
		
		// 处理分享
		handleShare() {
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
				title: this.activity.name,
				summary: this.activity.description.substring(0, 50) + '...',
				imageUrl: this.activityImages && this.activityImages.length > 0 ? this.activityImages[0] : '',
				href: `https://api.zwolno.icu/api/share.php?id=${this.id}&type=activity`,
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
		
		// 复制链接
		copyLink() {
			const shareLink = `https://api.zwolno.icu/api/share.php?id=${this.id}&type=activity`;
			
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
		
		// 生成分享海报
		async generatePoster() {
			uni.showLoading({
				title: '正在生成海报...'
			});
			
			try {
				// 这里应该根据活动信息动态生成海报
				// 这里简化处理，可以替换成实际的海报生成逻辑
				
				// 模拟生成海报的延迟
				await new Promise(resolve => setTimeout(resolve, 1000));
				
				// 假设这是生成好的海报URL
				// 实际应用中应该调用绘图API或后端服务来生成海报
				this.posterUrl = this.activityImages && this.activityImages.length > 0
					? this.activityImages[0]
					: '/static/activity-default.png';
					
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
		
		// 关闭海报弹窗
		closePoster() {
			this.showPoster = false;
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
					if (err.errMsg.indexOf('auth deny') >= 0) {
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
		
		// 检查收藏状态
		checkFavoriteStatus() {
			// 检查用户登录状态
			const token = uni.getStorageSync('token');
			if (!token) return;
			
			// 收藏类型6表示文化活动
			api.favorites.checkFavoriteStatus(this.id, 6)
				.then(res => {
					if (res.code === 200) {
						this.isCollected = res.data;
					}
				})
				.catch(err => {
					console.error('检查收藏状态失败:', err);
			});
		},
		
		// 收藏/取消收藏
		toggleCollect() {
			// 检查用户登录状态
			const token = uni.getStorageSync('token');
			if (!token) {
				uni.showToast({
					title: '请先登录',
					icon: 'none'
				});
				
				setTimeout(() => {
					uni.navigateTo({
						url: '/pages/login/login'
					});
				}, 1500);
				return;
			}
			
			// 根据当前收藏状态决定调用收藏还是取消收藏API
			const apiCall = this.isCollected ? 
				api.favorites.deleteFavorite(this.id, 6) : 
				api.favorites.addFavorite(this.id, 6);
			
			apiCall
				.then(res => {
					if (res.code === 200) {
			this.isCollected = !this.isCollected;
			
			uni.showToast({
				title: this.isCollected ? '收藏成功' : '已取消收藏',
				icon: 'success'
						});
					} else {
						uni.showToast({
							title: res.message || '操作失败',
							icon: 'none'
						});
					}
				})
				.catch(err => {
					console.error('收藏操作失败:', err);
					uni.showToast({
						title: '网络异常，请稍后重试',
						icon: 'none'
					});
			});
		},
		
		// 立即报名
		registerActivity() {
			// 检查用户登录状态
			const token = uni.getStorageSync('token');
			const userInfo = uni.getStorageSync('userInfo');
			
			if (!token || !userInfo) {
				uni.showModal({
					title: '提示',
					content: '报名活动需要先登录账号',
					confirmText: '去登录',
					cancelText: '取消',
					success: (res) => {
						if (res.confirm) {
							// 跳转到登录页面
							uni.navigateTo({
								url: '/pages/login/login',
								success: () => {
									console.log('跳转到登录页面成功');
								},
								fail: (err) => {
									console.error('跳转登录页面失败:', err);
									uni.showToast({
										title: '页面跳转失败',
										icon: 'none'
									});
								}
							});
						}
					}
				});
				return;
			}
			
			// 已登录，继续报名流程
			console.log('用户已登录，继续报名流程');
			uni.navigateTo({
				url: `/pages/culture/register?id=${this.id}&name=${encodeURIComponent(this.activity.name)}&price=${this.activity.price}`,
				success: () => {
					console.log('跳转到报名页面成功');
				},
				fail: (err) => {
					console.error('跳转报名页面失败:', err);
					uni.showToast({
						title: '页面跳转失败',
						icon: 'none'
					});
				}
			});
		},
		
		// 导航到活动地点
		navigateToActivity() {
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
				name: this.activity.name,
				address: this.activity.address,
				success: () => {
					console.log('地图打开成功');
					// 关闭弹窗
					this.closeMapPopup();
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
		
		// 处理图片加载错误
		handleImageError(index) {
			const imgUrl = this.activityImages[index];
			console.error(`图片加载失败，索引：${index}，URL：${imgUrl}`);
			
			// 使用默认图片
					this.$set(this.activityImages, index, '/static/activity-default.png');
		},
		
		// 处理相关活动图片加载错误
		handleRelatedImageError(index) {
			console.error(`相关活动图片加载失败，索引：${index}`);
			
			// 使用默认图片
			this.$set(this.relatedActivities[index], 'cover_image', '/static/activity-default.png');
			this.$set(this.relatedActivities[index], 'image', '/static/activity-default.png');
		},
		
		// 获取缓存图片URL
		getImageUrl(imageUrl, defaultImage = '/static/activity-default.png') {
			return imageCache.getImageUrl(imageUrl, this.baseURL, defaultImage);
		}
	}
}
</script>

<style lang="scss">
.activity-detail {
	min-height: 100vh;
	background-color: #f8f5f0;
	padding-bottom: 100px; /* 为底部按钮留出空间 */
	
	/* 导航栏 */
	.nav-bar {
		background: linear-gradient(135deg, #1E88E5, #3498DB);
		padding: 10px 20px;
		display: flex;
		align-items: center;
		height: 44px;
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
		
		.share-btn {
			width: 40px;
			height: 40px;
			display: flex;
			align-items: center;
			justify-content: center;
			position: absolute;
			right: 5px;
			z-index: 2;
		}
		
		.title {
			color: #fff;
			font-size: 18px;
			font-weight: bold;
			width: 100%;
			text-align: center;
			letter-spacing: 1px;
			text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
		}
	}
	
	/* 轮播图 */
	.banner-swiper {
		width: 100%;
		height: 240px;
		
		.banner-image {
			width: 100%;
			height: 100%;
		}
	}
	
	/* 活动信息 */
	.activity-info {
		background-color: #fff;
		padding: 20px;
		box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
		border-radius: 8px;
		margin: 0 12px 0px;
		transform: translateY(-20px);
		
		.activity-title {
			font-size: 18px;
			font-weight: bold;
			color: #333;
			margin-bottom: 10px;
		}
		
		.activity-tags {
			display: flex;
			flex-wrap: wrap;
			margin-bottom: 15px;
			
			.tag {
				font-size: 12px;
				color: #1E88E5;
				background-color: rgba(30, 136, 229, 0.1);
				padding: 4px 10px;
				border-radius: 12px;
				margin-right: 8px;
				margin-bottom: 8px;
			}
		}
		
		.info-row {
			display: flex;
			align-items: center;
			margin-bottom: 12px;
			
			.info-icon {
				font-size: 16px;
				margin-right: 10px;
				width: 20px;
				text-align: center;
				color: #1E88E5;
			}
			
			.info-text {
				font-size: 14px;
				color: #666;
				flex: 1;
				
				.price-text {
					color: #FFA000;
					font-weight: 500;
				}
				
				.free-text {
					color: #4CAF50;
					font-weight: 500;
				}
			}
			
			.navigate-btn {
				display: flex;
				align-items: center;
				background-color: rgba(30, 136, 229, 0.1);
				padding: 5px 10px;
				border-radius: 15px;
				
				text {
					font-size: 12px;
					color: #1E88E5;
					margin-left: 4px;
				}
			}
		}
	}
	
	/* 详情部分 */
	.detail-section, .culture-section, .related-section {
		background-color: #fff;
		padding: 20px;
		margin: 0 12px 12px;
		border-radius: 8px;
		box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
		
		.section-title {
			font-size: 16px;
			font-weight: bold;
			color: #333;
			margin-bottom: 15px;
			position: relative;
			padding-left: 12px;
			
			&::before {
				content: '';
				position: absolute;
				left: 0;
				top: 4px;
				width: 4px;
				height: 16px;
				background-color: #1E88E5;
				border-radius: 2px;
			}
		}
		
		/* 分隔线 */
		.section-divider {
			height: 1px;
			background: linear-gradient(to right, rgba(30, 136, 229, 0.1), rgba(30, 136, 229, 0.5), rgba(30, 136, 229, 0.1));
			margin: 25px 0;
		}
		
		/* 添加rich-text样式 */
		rich-text {
			font-size: 14px;
			line-height: 1.6;
			color: #666;
			margin-bottom: 30px; /* 增加底部间距 */
			
			:deep(div), :deep(p) {
				font-size: 14px;
				line-height: 1.6;
				color: #666;
				margin-bottom: 10px;
			}
			
			:deep(ul), :deep(ol) {
				padding-left: 20px;
				margin-bottom: 10px;
			}
			
			:deep(li) {
				font-size: 14px;
				line-height: 1.6;
				color: #666;
				margin-bottom: 5px;
			}
			
			:deep(h1), :deep(h2), :deep(h3), :deep(h4), :deep(h5), :deep(h6) {
				color: #333;
				font-weight: bold;
				margin: 15px 0 10px;
			}
			
			:deep(img) {
				max-width: 100%;
				margin: 10px 0;
				border-radius: 8px;
			}
			
			:deep(a) {
				color: #1E88E5;
				text-decoration: underline;
			}
		}
	}
	
	/* 活动亮点 */
	.highlight-item {
		display: flex;
		margin-bottom: 15px;
		background-color: rgba(30, 136, 229, 0.05);
		padding: 12px;
		border-radius: 8px;
		
		.highlight-number {
			width: 24px;
			height: 24px;
			background-color: #1E88E5;
			color: #fff;
			border-radius: 12px;
			font-size: 14px;
			display: flex;
			align-items: center;
			justify-content: center;
			margin-right: 10px;
			flex-shrink: 0;
		}
		
		.highlight-content {
			flex: 1;
			
			.highlight-title {
				font-size: 15px;
				font-weight: bold;
				color: #333;
				margin-bottom: 5px;
			}
			
			.highlight-desc {
				font-size: 14px;
				color: #666;
				line-height: 1.5;
			}
		}
	}
	
	/* 注意事项 */
	.notice-list {
		.notice-item {
			display: flex;
			margin-bottom: 10px;
			
			.notice-dot {
				margin-right: 8px;
				color: #FFA000;
				font-size: 16px;
				line-height: 1.4;
			}
			
			.notice-text {
				font-size: 14px;
				color: #666;
				line-height: 1.5;
				flex: 1;
			}
		}
	}
	
	/* 文化背景 */
	.culture-content {
		font-size: 14px;
		color: #666;
		line-height: 1.6;
		
		/* 添加一些特殊样式突出文化背景内容 */
		background-color: rgba(30, 136, 229, 0.03);
		padding: 15px;
		border-radius: 8px;
		border-left: 3px solid #1E88E5;
	}
	
	/* 相关推荐 */
	.related-scroll {
		white-space: nowrap;
		padding: 5px 0;
		
		.related-item {
			display: inline-block;
			width: 160px;
			margin-right: 15px;
			border-radius: 8px;
			overflow: hidden;
			background-color: #fff;
			box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
			transition: transform 0.3s ease;
			
			&:active {
				transform: scale(0.97);
			}
			
			.related-image {
				width: 160px;
				height: 100px;
				object-fit: cover;
			}
			
			.related-name {
				font-size: 14px;
				font-weight: bold;
				color: #333;
				padding: 8px 10px 4px;
				white-space: normal;
				text-overflow: ellipsis;
				overflow: hidden;
				display: -webkit-box;
				-webkit-line-clamp: 2;
				line-clamp: 2;
				-webkit-box-orient: vertical;
				height: 57px; /* 增加高度以容纳更多文本 */
				word-break: break-all; /* 确保长单词也会换行 */
				line-height: 1.5; /* 调整行高以确保两行文本显示完整 */
				max-width: 100%; /* 确保不会超出容器宽度 */
			}
			
			.related-date {
				font-size: 12px;
				color: #FFA000;
				padding: 0 10px 10px;
				white-space: nowrap;
				overflow: hidden;
				text-overflow: ellipsis;
				max-width: 100%;
			}
		}
	}
	
	/* 底部按钮 */
	.bottom-actions {
		position: fixed;
		bottom: 0;
		left: 0;
		right: 0;
		height: 60px;
		background-color: #fff;
		display: flex;
		align-items: center;
		padding: 0 20px;
		box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.05);
		
		.collect-btn {
			display: flex;
			flex-direction: column;
			align-items: center;
			margin-right: 20px;
			
			text {
				font-size: 12px;
				color: #999;
				margin-top: 2px;
			}
		}
		
		.register-btn {
			flex: 1;
			height: 40px;
			background: linear-gradient(to right, #1E88E5, #3498DB);
			color: #fff;
			font-size: 16px;
			font-weight: 500;
			border-radius: 20px;
			display: flex;
			align-items: center;
			justify-content: center;
			margin: 0;
			transition: all 0.3s ease;
			
			&:active {
				transform: scale(0.98);
				background: linear-gradient(to right, #1976D2, #2980B9);
				box-shadow: 0 2px 8px rgba(30, 136, 229, 0.15);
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
</style> 