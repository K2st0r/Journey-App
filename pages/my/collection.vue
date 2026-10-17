<template>
	<view class="collection">
		<!-- 导航栏 -->
		<view class="nav-bar" :style="{ paddingTop: statusBarHeight + 'px' }">
			<view class="back" @tap="goBack">
				<uni-icons type="left" size="20" color="#fff"></uni-icons>
			</view>
			<view class="title">我的收藏</view>
			<view class="placeholder" style="width: 60rpx;"></view>
		</view>

		<!-- 收藏类型切换 -->
		<view class="tab-bar" :style="{ top: (statusBarHeight + 44) + 'px' }">
			<view 
				v-for="(item, index) in tabList" 
				:key="index" 
				class="tab-item" 
				:class="{ active: currentTab === item.type }"
				@tap="switchTab(item.type)"
			>
				{{ item.name }}
			</view>
		</view>

		<!-- 收藏列表 -->
		<view class="collection-list" v-if="currentTab === 3" :style="{ paddingTop: (statusBarHeight + 90) + 'px' }">
			<!-- 商品收藏 -->
			<view class="product-item" v-for="(item, index) in collectionList" :key="index" @tap="goToProductDetail(item.targetId)">
				<view class="product-image" v-if="item.product && item.product.image">
					<image :src="item.product.image" mode="aspectFill"></image>
				</view>
				<view class="product-info">
					<view class="product-name">{{ item.product ? item.product.name : '商品已下架' }}</view>
					<view class="product-price" v-if="item.product">¥{{ item.product.price }}</view>
					<view class="product-time">{{ formatTime(item.createTime) }}</view>
				</view>
				<view class="delete-btn" @tap.stop="deleteFavorite(item.id, item.targetId)">
					<uni-icons type="trash" size="20" color="#FF5252"></uni-icons>
				</view>
			</view>
		</view>
		
		<view class="collection-list" v-else-if="currentTab === 2" :style="{ paddingTop: (statusBarHeight + 90) + 'px' }">
			<!-- 帖子收藏 -->
			<view class="post-item" v-for="(item, index) in collectionList" :key="index" @tap="goToPostDetail(item.targetId)">
				<view class="item-header">
				<view class="post-info">
					<view class="post-title">{{ item.post ? item.post.title : '帖子已删除' }}</view>
					<view class="post-meta" v-if="item.post">
						<text class="category">{{ item.post.categoryName || '未分类' }}</text>
							<view class="collection-time">{{ formatTime(item.createTime) }}</view>
						</view>
					</view>
					<view class="delete-btn" @tap.stop="deleteFavorite(item.id, item.targetId)">
						<uni-icons type="trash" size="20" color="#FF5252"></uni-icons>
					</view>
				</view>
				
				<view class="post-footer">
						<view class="stats">
							<view class="stat-item">
							<uni-icons type="eye" size="14" color="#2196F3"></uni-icons>
							<text>{{ item.post ? (item.post.viewCount || 0) : 0 }}</text>
							</view>
							<view class="stat-item">
							<uni-icons type="chat" size="14" color="#2196F3"></uni-icons>
							<text>{{ item.post ? (item.post.replyCount || 0) : 0 }}</text>
							</view>
							<view class="stat-item">
							<uni-icons type="heart" size="14" color="#2196F3"></uni-icons>
							<text>{{ item.post ? (item.post.likeCount || 0) : 0 }}</text>
							</view>
						</view>
					</view>
			</view>
		</view>
		
		<view class="collection-list" v-else-if="currentTab === 4" :style="{ paddingTop: (statusBarHeight + 90) + 'px' }">
			<!-- 景点收藏 -->
			<view class="spot-item" v-for="(item, index) in collectionList" :key="index" @tap="goToSpotDetail(item.targetId)">
				<view class="item-header">
				<view class="spot-image" v-if="item.building && item.building.image">
					<image :src="getImageUrl(item.building.image)" mode="aspectFill"></image>
				</view>
				<view class="spot-info">
					<view class="spot-name">{{ item.building ? item.building.name : '景点已下架' }}</view>
					<view class="spot-location" v-if="item.building && item.building.location">
							<uni-icons type="location" size="14" color="#2196F3"></uni-icons>
						<text>{{ item.building.location }}</text>
				</view>
				<view class="collection-time">{{ formatTime(item.createTime) }}</view>
				</view>
				<view class="delete-btn" @tap.stop="deleteFavorite(item.id, item.targetId)">
						<uni-icons type="trash" size="20" color="#FF5252"></uni-icons>
					</view>
				</view>
				
				<view class="item-desc" v-if="item.building">
					{{ item.building.description ? (item.building.description.length > 50 ? item.building.description.substr(0, 50) + '...' : item.building.description) : '' }}
				</view>
			</view>
		</view>
		
		<view class="collection-list" v-else-if="currentTab === 5" :style="{ paddingTop: (statusBarHeight + 90) + 'px' }">
			<!-- 文物收藏 -->
			<view class="spot-item" v-for="(item, index) in collectionList" :key="index" @tap="goToHeritageDetail(item.targetId)">
				<view class="item-header">
					<view class="spot-image" v-if="item.heritage && item.heritage.image">
					<image :src="getImageUrl(item.heritage.image)" mode="aspectFill"></image>
				</view>
					<view class="spot-info">
						<view class="spot-name">{{ item.heritage ? item.heritage.name : '文物已下架' }}</view>
					<view class="heritage-period" v-if="item.heritage && item.heritage.period">
						<text>{{ item.heritage.period }}</text>
					</view>
					<view class="collection-time">{{ formatTime(item.createTime) }}</view>
				</view>
				<view class="delete-btn" @tap.stop="deleteFavorite(item.id, item.targetId)">
						<uni-icons type="trash" size="20" color="#FF5252"></uni-icons>
					</view>
				</view>
				
				<view class="item-desc" v-if="item.heritage">
					{{ item.heritage.description ? (item.heritage.description.length > 50 ? item.heritage.description.substr(0, 50) + '...' : item.heritage.description) : '' }}
				</view>
			</view>
		</view>

		<!-- 文化活动收藏 -->
		<view class="collection-list" v-else-if="currentTab === 6" :style="{ paddingTop: (statusBarHeight + 90) + 'px' }">
			<view class="spot-item activity-item" v-for="(item, index) in collectionList" :key="index" @tap="goToActivityDetail(item.targetId)">
				<view class="item-header">
					<view class="spot-image" v-if="item.activity && item.activity.cover_image">
					<image :src="getImageUrl(item.activity.cover_image)" mode="aspectFill"></image>
				</view>
					<view class="spot-info">
						<view class="spot-name">{{ item.activity ? item.activity.name : '活动已下架' }}</view>
				<view class="activity-info">
					<view class="activity-date" v-if="item.activity && item.activity.date_string">
								<uni-icons type="calendar" size="14" color="#2196F3"></uni-icons>
						<text>{{ item.activity.date_string }}</text>
					</view>
					<view class="activity-address" v-if="item.activity && item.activity.address">
								<uni-icons type="location" size="14" color="#2196F3"></uni-icons>
						<text>{{ item.activity.address }}</text>
							</view>
					</view>
					<view class="collection-time">{{ formatTime(item.createTime) }}</view>
				</view>
				<view class="delete-btn" @tap.stop="deleteFavorite(item.id, item.targetId)">
						<uni-icons type="trash" size="20" color="#FF5252"></uni-icons>
					</view>
				</view>
			</view>
		</view>

		<!-- AR体验收藏 -->
		<view class="collection-list" v-else-if="currentTab === 7" :style="{ paddingTop: (statusBarHeight + 90) + 'px' }">
			<view class="spot-item ar-item" v-for="(item, index) in collectionList" :key="index" @tap="goToARDetail(item.targetId)">
				<view class="item-header">
					<view class="spot-image" v-if="item.ar_experience && item.ar_experience.image">
						<image :src="getImageUrl(item.ar_experience.image)" mode="aspectFill"></image>
					</view>
					<view class="spot-info">
						<view class="spot-name">{{ item.ar_experience ? item.ar_experience.title : 'AR体验已下架' }}</view>
						<view class="ar-category" v-if="item.ar_experience && item.ar_experience.category">
							<text>{{ item.ar_experience.category }}</text>
						</view>
						<view class="ar-rating" v-if="item.ar_experience && item.ar_experience.rating">
							<uni-icons type="star-filled" size="14" color="#FFB000"></uni-icons>
							<text>{{ parseFloat(item.ar_experience.rating).toFixed(1) }}</text>
						</view>
						<view class="collection-time">{{ formatTime(item.createTime) }}</view>
					</view>
					<view class="delete-btn" @tap.stop="deleteFavorite(item.id, item.targetId)">
						<uni-icons type="trash" size="20" color="#FF5252"></uni-icons>
					</view>
				</view>
				
				<view class="item-desc" v-if="item.ar_experience">
					{{ item.ar_experience.description ? (item.ar_experience.description.length > 50 ? item.ar_experience.description.substr(0, 50) + '...' : item.ar_experience.description) : '' }}
				</view>
			</view>
		</view>

		<!-- 加载更多 -->
		<view class="load-more" v-if="collectionList.length > 0">
			<uni-load-more :status="loadMoreStatus" :contentText="loadMoreText" />
		</view>

		<!-- 空状态 -->
		<view class="empty" v-if="collectionList.length === 0 && !isLoading" :style="{ paddingTop: (statusBarHeight + 90) + 'px' }">
			<image src="/static/empty.png" mode="aspectFit"></image>
			<text>暂无收藏内容</text>
		</view>
	</view>
</template>

<script>
	import api from '@/api/index.js';

	export default {
		data() {
			return {
				tabList: [
					{ name: '商品', type: 3 },
					{ name: '帖子', type: 2 },
					{ name: '景点', type: 4 },
					{ name: '文物', type: 5 },
					{ name: '活动', type: 6 },
					{ name: 'AR体验', type: 7 }
				],
				currentTab: 3, // 默认显示商品收藏
				collectionList: [],
				page: 1,
				pageSize: 10,
				isLoading: false,
				hasMore: true,
				userInfo: null,
				statusBarHeight: 20, // 添加状态栏高度
				loadMoreStatus: 'more',
				loadMoreText: {
					contentdown: '上拉加载更多',
					contentrefresh: '正在加载...',
					contentnomore: '没有更多了'
				}
			}
		},
		onLoad() {
			this.getUserInfo();
			this.loadCollectionList();
			this.getStatusBarHeight(); // 获取状态栏高度
		},
		methods: {
			// 获取状态栏高度
			getStatusBarHeight() {
				const systemInfo = uni.getSystemInfoSync();
				this.statusBarHeight = systemInfo.statusBarHeight || 20;
			},

			// 获取用户信息
			async getUserInfo() {
				try {
					const userInfoStr = uni.getStorageSync('userInfo');
					if (!userInfoStr) {
						this.userInfo = null;
						return;
					}
					this.userInfo = JSON.parse(userInfoStr);
				} catch (error) {
					console.error('获取用户信息失败:', error);
					this.userInfo = null;
				}
			},

			// 切换标签
			switchTab(type) {
				if (this.currentTab === type) return;
				this.currentTab = type;
				this.page = 1;
				this.collectionList = [];
				this.hasMore = true;
				this.loadCollectionList();
			},

			// 加载收藏列表
			async loadCollectionList() {
				if (this.isLoading || !this.hasMore) return;
				
				try {
					this.isLoading = true;
					this.loadMoreStatus = 'loading';

					// 使用新的收藏API
					const res = await api.favorites.getFavoritesList(this.currentTab);
					
					if (res && res.code === 200) {
						const newList = res.data || [];
						
						// 更新列表数据
						if (this.page === 1) {
							this.collectionList = newList;
						} else {
							this.collectionList = [...this.collectionList, ...newList];
						}

						// 更新加载状态
						this.hasMore = newList.length >= this.pageSize;
						this.loadMoreStatus = this.hasMore ? 'more' : 'noMore';
					} else {
						this.loadMoreStatus = 'more';
						uni.showToast({
							title: res?.message || '加载失败',
							icon: 'none'
						});
					}
				} catch (error) {
					console.error('加载收藏列表失败:', error);
					this.loadMoreStatus = 'more';
					uni.showToast({
						title: '加载失败，请稍后重试',
						icon: 'none'
					});
				} finally {
					this.isLoading = false;
				}
			},

			// 删除收藏
			async deleteFavorite(id, targetId) {
				uni.showModal({
					title: '确认删除',
					content: '确定要取消收藏吗？',
					success: async (res) => {
						if (res.confirm) {
							try {
								uni.showLoading({ title: '正在删除...' });
								
								console.log('删除收藏参数:', { id, targetId, type: this.currentTab });
								
								// 调用删除收藏API
								const result = await api.favorites.deleteFavorite(targetId, this.currentTab);
								
								if (result && result.code === 200) {
									// 从列表中移除
									this.collectionList = this.collectionList.filter(item => item.id !== id);
									
									uni.showToast({
										title: '已取消收藏',
										icon: 'success'
									});
								} else {
									uni.showToast({
										title: result?.message || '操作失败',
										icon: 'none'
									});
								}
							} catch (error) {
								console.error('取消收藏失败:', error);
								uni.showToast({
									title: '操作失败，请稍后重试',
									icon: 'none'
								});
							} finally {
								uni.hideLoading();
							}
						}
					}
				});
			},

			// 格式化时间
			formatTime(timestamp) {
				if (!timestamp) return '未知时间';

				const date = new Date(timestamp);
				const now = new Date();
				const diff = now - date;

				// 小于1小时
				if (diff < 3600000) {
					const minutes = Math.floor(diff / 60000);
					return `${minutes}分钟前`;
				}
				// 小于24小时
				else if (diff < 86400000) {
					const hours = Math.floor(diff / 3600000);
					return `${hours}小时前`;
				}
				// 小于7天
				else if (diff < 604800000) {
					const days = Math.floor(diff / 86400000);
					return `${days}天前`;
				}
				// 大于7天显示具体日期
				else {
					return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
				}
			},

			// 返回上一页
			goBack() {
				uni.navigateBack();
			},

			// 跳转到商品详情
			goToProductDetail(id) {
				uni.navigateTo({
					url: `/pages/mall/detail?id=${id}`
				});
			},

			// 跳转到帖子详情
			goToPostDetail(id) {
				uni.navigateTo({
					url: `/pages/post/detail?id=${id}`
				});
			},

			// 跳转到景点详情
			goToSpotDetail(id) {
				uni.navigateTo({
					url: `/pages/guide/detail?id=${id}`
				});
			},
			
			// 跳转到文物详情
			goToHeritageDetail(id) {
				uni.navigateTo({
					url: `/pages/index/heritage/heritage?id=${id}`
				});
			},
			
			// 跳转到活动详情
			goToActivityDetail(id) {
				uni.navigateTo({
					url: `/pages/culture/detail?id=${id}`
				});
			},
			
			// 跳转到AR体验详情
			goToARDetail(id) {
				// 先获取AR体验详情，然后跳转到ARWebview
				const arItem = this.collectionList.find(item => item.targetId === id);
				if (arItem && arItem.ar_experience) {
					uni.navigateTo({
						url: `/pages/AR/ARWebview?url=${encodeURIComponent(arItem.ar_experience.url)}&title=${encodeURIComponent(arItem.ar_experience.title)}`
					});
				} else {
					uni.showToast({
						title: 'AR体验信息不完整',
						icon: 'none'
					});
				}
			},
			
			// 处理图片URL
			getImageUrl(imageUrl) {
				if (!imageUrl) {
					return '/static/spot-default.png';
				}
				
				// 如果是完整URL(以http或https开头)
				if (imageUrl.startsWith('http')) {
					return imageUrl;
				}
				
				// 检查是否是相对路径(以/开头)
				if (imageUrl.startsWith('/')) {
					// 确保路径中没有重复的/api
					if (imageUrl.startsWith('/api/')) {
						return `https://api.zwolno.icu${imageUrl}`;
					} else {
						return `https://api.zwolno.icu/api${imageUrl}`;
					}
				}
				
				// 活动图片可能存储为没有前缀的相对路径
				if (this.currentTab === 6) {
					// 为文化活动图片添加适当的前缀
					return `https://api.zwolno.icu/api/uploads/activities/${imageUrl}`;
				}
				
				// 其他情况，直接返回
				return imageUrl;
			}
		},
		// 下拉刷新
		onPullDownRefresh() {
			this.page = 1;
			this.hasMore = true;
			this.loadCollectionList().then(() => {
				uni.stopPullDownRefresh();
			});
		},
		// 上拉加载更多
		onReachBottom() {
			if (this.hasMore) {
				this.page++;
				this.loadCollectionList();
			}
		}
	}
</script>

<style lang="scss">
	.collection {
		min-height: 100vh;
		background-color: #f5f6fa;
		position: relative;
		
		// 海浪装饰元素
		&::after {
			content: '';
			position: fixed;
			bottom: 0;
			left: 0;
			right: 0;
			height: 160rpx;
			background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%232196F3" fill-opacity="0.1" d="M0,160L48,186.7C96,213,192,267,288,261.3C384,256,480,192,576,186.7C672,181,768,235,864,234.7C960,235,1056,181,1152,170.7C1248,160,1344,192,1392,208L1440,224L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>');
			background-size: cover;
			opacity: 0.7;
			z-index: 1;
			pointer-events: none;
		}

		.nav-bar {
			position: fixed;
			top: 0;
			left: 0;
			right: 0;
			height: 88rpx; /* 恢复固定高度 */
			background: linear-gradient(135deg, #2196F3, #1976D2);
			display: flex;
			align-items: center;
			justify-content: space-between;
			padding: 0 30rpx;
			z-index: 100;
			box-shadow: 0 4rpx 12rpx rgba(33, 150, 243, 0.2);
			
			&::before {
				content: '';
				position: absolute;
				top: 0;
				left: 0;
				right: 0;
				height: 100%;
				background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23FFFFFF" fill-opacity="0.05" d="M0,96L48,112C96,128,192,160,288,181.3C384,203,480,213,576,192C672,171,768,117,864,117.3C960,117,1056,171,1152,197.3C1248,224,1344,224,1392,224L1440,224L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>');
				background-size: cover;
				opacity: 0.2;
				z-index: -1;
			}

			.back {
				width: 60rpx;
				height: 60rpx;
				display: flex;
				align-items: center;
				justify-content: center;
				background-color: rgba(255, 255, 255, 0.15);
				border-radius: 50%;
				transition: all 0.3s ease;
				box-shadow: 0 2rpx 8rpx rgba(0, 0, 0, 0.1);
				
				&:active {
					transform: scale(0.9);
					background-color: rgba(255, 255, 255, 0.25);
				}
			}

			.title {
				flex: 1;
				text-align: center;
				font-size: 34rpx;
				font-weight: 600;
				color: #fff;
				text-shadow: 0 2rpx 4rpx rgba(0, 0, 0, 0.1);
				letter-spacing: 2rpx;
			}
			
			.placeholder {
				width: 60rpx;
			}
		}
		
		.tab-bar {
			position: fixed;
			left: 0;
			right: 0;
			height: 80rpx;
			background-color: #fff;
			display: flex;
			align-items: center;
			justify-content: space-between;
			padding: 0 12rpx;
			z-index: 99;
			border-bottom: 1rpx solid rgba(33, 150, 243, 0.1);
			box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.03);
			overflow-x: auto;
			white-space: nowrap;
			
			&::-webkit-scrollbar {
				display: none;
			}
			
			.tab-item {
				position: relative;
				flex: 1;
				padding: 0 8rpx;
				height: 80rpx;
				line-height: 80rpx;
				font-size: 24rpx;
				color: #666;
				text-align: center;
				transition: all 0.3s ease;
				
				&.active {
					color: #2196F3;
					font-weight: bold;
					
					&:after {
						content: "";
						position: absolute;
						bottom: 0;
						left: 50%;
						transform: translateX(-50%);
						width: 30rpx;
						height: 4rpx;
						background: linear-gradient(90deg, #2196F3, #1976D2);
						border-radius: 2rpx;
					}
				}
				
				&:active {
					transform: scale(0.95);
				}
			}
		}

		.collection-list {
			padding: 20rpx;
			position: relative;
			z-index: 2;

			.product-item {
				background-color: #fff;
				border-radius: 16rpx;
				padding: 20rpx;
				margin-bottom: 20rpx;
				display: flex;
				align-items: center;
				box-shadow: 0 4rpx 16rpx rgba(0, 0, 0, 0.05);
				transition: all 0.3s ease;
				border: 1rpx solid rgba(33, 150, 243, 0.1);
				
				&:active {
					transform: scale(0.98);
					box-shadow: 0 2rpx 8rpx rgba(33, 150, 243, 0.1);
				}
				
				.product-image {
					width: 140rpx;
					height: 140rpx;
					border-radius: 12rpx;
					overflow: hidden;
					margin-right: 20rpx;
					box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.1);
					
					image {
						width: 100%;
						height: 100%;
						object-fit: cover;
					}
				}
				
				.product-info {
					flex: 1;
					
					.product-name {
						font-size: 28rpx;
						color: #333;
						margin-bottom: 10rpx;
						line-height: 1.4;
						font-weight: 500;
					}
					
					.product-price {
						font-size: 30rpx;
						color: #FF9800;
						font-weight: bold;
						margin-bottom: 10rpx;
						background: linear-gradient(90deg, #FF9800, #FF5722);
						-webkit-background-clip: text;
						-webkit-text-fill-color: transparent;
					}
					
					.product-time {
						font-size: 24rpx;
						color: #999;
					}
				}
				
				.delete-btn {
					width: 60rpx;
					height: 60rpx;
				display: flex;
					align-items: center;
					justify-content: center;
					background: rgba(255, 82, 82, 0.05);
					border-radius: 50%;
				transition: all 0.3s ease;

				&:active {
						background: rgba(255, 82, 82, 0.1);
						transform: scale(0.9);
						}
					}
				}

			.post-item,
			.spot-item {
				background-color: #fff;
				border-radius: 16rpx;
				padding: 30rpx;
				margin-bottom: 20rpx;
				display: flex;
				flex-direction: column;
				box-shadow: 0 4rpx 16rpx rgba(0, 0, 0, 0.05);
				transition: all 0.3s ease;
				border: 1rpx solid rgba(33, 150, 243, 0.1);
				position: relative;
				overflow: hidden;

				&::after {
					content: '';
					position: absolute;
					top: 0;
					left: 0;
					width: 100%;
					height: 6rpx;
					background: linear-gradient(90deg, #2196F3, #1976D2);
					opacity: 0.7;
				}

				&:active {
					transform: scale(0.98);
					box-shadow: 0 2rpx 8rpx rgba(33, 150, 243, 0.1);
				}

				.item-header {
					display: flex;
					margin-bottom: 16rpx;

				.spot-image {
						width: 160rpx;
						height: 160rpx;
						border-radius: 12rpx;
					overflow: hidden;
					margin-right: 20rpx;
						box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.1);
						flex-shrink: 0;
					
					image {
						width: 100%;
						height: 100%;
						object-fit: cover;
							transition: transform 0.3s ease;
							
							&:hover {
								transform: scale(1.05);
							}
					}
				}
				
					.post-info,
				.spot-info {
					flex: 1;
						margin-right: 16rpx;
						display: flex;
						flex-direction: column;
						justify-content: space-between;

						.post-title,
					.spot-name {
						font-size: 30rpx;
						font-weight: 500;
						color: #333;
						margin-bottom: 16rpx;
						line-height: 1.4;
					}

						.post-meta {
						display: flex;
						align-items: center;
							justify-content: space-between;

							.category {
							font-size: 24rpx;
								color: #2196F3;
								background-color: rgba(33, 150, 243, 0.1);
								padding: 4rpx 16rpx;
								border-radius: 20rpx;
				}

				.collection-time {
					font-size: 24rpx;
					color: #999;
				}
						}
						
						.spot-location,
						.activity-date,
						.activity-address {
				display: flex;
							align-items: center;
							margin-bottom: 10rpx;

							uni-icons {
								margin-right: 8rpx;
								flex-shrink: 0;
				}

							text {
								font-size: 24rpx;
								color: #666;
								white-space: nowrap;
					overflow: hidden;
								text-overflow: ellipsis;
							}
					}

					.heritage-period {
						font-size: 24rpx;
							color: #2196F3;
							background-color: rgba(33, 150, 243, 0.1);
							padding: 4rpx 16rpx;
							border-radius: 20rpx;
							display: inline-block;
						margin-bottom: 10rpx;
							max-width: fit-content;
				}

				.collection-time {
					font-size: 24rpx;
					color: #999;
							margin-top: 10rpx;
						}
				}

				.delete-btn {
						width: 60rpx;
						height: 60rpx;
				display: flex;
						align-items: center;
						justify-content: center;
						background: rgba(255, 82, 82, 0.05);
						border-radius: 50%;
				transition: all 0.3s ease;
						border: 1rpx solid rgba(255, 82, 82, 0.1);
						flex-shrink: 0;

				&:active {
							background: rgba(255, 82, 82, 0.1);
							transform: scale(0.9);
						}
					}
				}

				.post-footer {
					display: flex;
					align-items: center;
					border-top: 1rpx solid rgba(33, 150, 243, 0.1);
					padding-top: 16rpx;

					.stats {
						display: flex;
						align-items: center;

						.stat-item {
						display: flex;
						align-items: center;
							margin-right: 20rpx;
							font-size: 24rpx;
							color: #666;

						uni-icons {
							margin-right: 4rpx;
						}

						text {
								color: #666;
							}
						}
					}
				}
				
				.item-desc {
							font-size: 24rpx;
					color: #666;
					line-height: 1.6;
					border-top: 1rpx solid rgba(33, 150, 243, 0.1);
					padding-top: 16rpx;
						}
					}

			// 活动项特殊样式
			.activity-item {
				.item-header {
					.spot-image {
						height: 180rpx; // 增加活动图片高度
					}
					
					.spot-info {
						.activity-info {
						display: flex;
							flex-direction: column;
							
							.activity-date,
							.activity-address {
								width: 100%;

						text {
									max-width: 180rpx; // 限制文本宽度
						}
					}
				}
				}
				}
			}

			// AR体验项特殊样式
			.ar-item {
				.item-header {
					.spot-image {
						height: 160rpx;
					}
					
					.spot-info {
						.ar-category {
							font-size: 22rpx;
							color: #5DAE9E;
							background-color: rgba(93, 174, 158, 0.1);
							padding: 4rpx 12rpx;
							border-radius: 12rpx;
							display: inline-block;
							margin-bottom: 8rpx;
							max-width: fit-content;
						}
						
						.ar-rating {
							display: flex;
							align-items: center;
							margin-bottom: 8rpx;
							
							uni-icons {
								margin-right: 4rpx;
							}
							
							text {
								font-size: 22rpx;
								color: #FFB000;
								font-weight: 500;
							}
						}
					}
				}
			}
		}

		.load-more {
			padding: 20rpx 0;
			margin-bottom: 40rpx;
		}

		.empty {
			padding: 100rpx 0;
			display: flex;
			flex-direction: column;
			align-items: center;
			position: relative;

			image {
				width: 200rpx;
				height: 200rpx;
				margin-bottom: 20rpx;
				opacity: 0.8;
				animation: float 3s ease-in-out infinite;
			}

			text {
				font-size: 28rpx;
				color: #999;
				margin-bottom: 40rpx;
				text-shadow: 0 1rpx 2rpx rgba(0, 0, 0, 0.05);
			}
		}
	}
	
	// 响应式设计 - 小屏幕优化
	@media screen and (max-width: 750rpx) {
		.tab-bar {
			padding: 0 8rpx;
			
			.tab-item {
				font-size: 22rpx;
				padding: 0 6rpx;
				
				&.active {
					&:after {
						width: 24rpx;
					}
				}
			}
		}
	}
	
	@media screen and (max-width: 650rpx) {
		.tab-bar {
			padding: 0 4rpx;
			
			.tab-item {
				font-size: 20rpx;
				padding: 0 4rpx;
				
				&.active {
					&:after {
						width: 20rpx;
					}
				}
			}
		}
	}

	// 添加动画效果
	@keyframes fadeIn {
		from {
			opacity: 0;
			transform: translateY(20rpx);
		}
		to {
			opacity: 1;
			transform: translateY(0);
		}
	}
	
	@keyframes float {
		0% {
			transform: translateY(0);
		}
		50% {
			transform: translateY(-10rpx);
		}
		100% {
			transform: translateY(0);
		}
	}
</style> 