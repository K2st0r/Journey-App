<template>
	<view class="user-profile">
		<!-- 背景图 -->
		<view class="backdrop">
			<view class="backdrop-overlay"></view>
		</view>

		<!-- 用户信息 -->
		<view class="user">
			<view class="avatar-container">
				<view class="avatar">
					<image :src="userProfile && userProfile.avatar ? getAvatarUrl(userProfile.avatar) : '/static/logo.png'"
						mode="aspectFill"
						@error="e => e.target.src = '/static/logo.png'">
					</image>
				</view>
				<view class="avatar-border"></view>
			</view>
			<view class="content">
				<view class="name">{{ userProfile ? (userProfile.nickname || userProfile.username) : '用户' }}</view>
				<view class="user-stats">
					<view class="stat-item">
						<view class="stat-number">{{ userProfile ? userProfile.post_count : 0 }}</view>
						<view class="stat-label">帖子</view>
					</view>
					<view class="stat-item">
						<view class="stat-number">{{ userProfile ? userProfile.like_count : 0 }}</view>
						<view class="stat-label">获赞</view>
					</view>
					<view class="stat-item">
						<view class="stat-number">{{ userProfile ? userProfile.favorite_count : 0 }}</view>
						<view class="stat-label">收藏</view>
					</view>
				</view>
				<view class="join-time" v-if="userProfile && userProfile.create_time">
					加入时间：{{ formatJoinTime(userProfile.create_time) }}
				</view>
			</view>
		</view>

		<!-- 帖子列表标题 -->
		<view class="posts-header">
			<view class="posts-title">
				<view class="title-icon">📝</view>
				<text>TA的帖子</text>
			</view>
			<view class="posts-count">{{ postsData && postsData.pagination ? postsData.pagination.total : 0 }}篇</view>
		</view>

		<!-- 帖子列表 -->
		<view class="posts-container">
			<view class="posts grid" v-if="postList.length > 0">
				<view class="post-item" v-for="(item, index) in postList" :key="index" @tap="goToDetail(item)">
					<!-- 图片区域，只有在有图片时才显示 -->
					<view class="post-cover" v-if="item.images && item.images.length">
						<image 
							:src="item.images[0]"
							mode="aspectFill">
						</image>
					</view>
					<!-- 标题区域 -->
					<view class="post-title" :class="{'no-image': !item.images || item.images.length === 0}">
						{{ (item.title || '无标题').length > 20 ? (item.title || '无标题').substring(0, 20) + '...' : (item.title || '无标题') }}
					</view>
					<!-- 没有图片时显示内容摘要 -->
					<view class="post-summary" v-if="!item.images || item.images.length === 0">
						{{ (item.content_summary || item.content || '').length > 50 ? (item.content_summary || item.content || '').substring(0, 50) + '...' : (item.content_summary || item.content || '') }}
					</view>
					<!-- 底部信息区域 -->
					<view class="post-info-bar">
						<view class="post-time">{{ formatTime(item.create_time) }}</view>
						<view class="post-stats">
							<view class="stat">
								<uni-icons type="eye" size="12" color="#999"></uni-icons>
								<text>{{ item.view_count || 0 }}</text>
							</view>
							<view class="stat">
								<uni-icons type="heart" size="12" color="#999"></uni-icons>
								<text>{{ item.like_count || 0 }}</text>
							</view>
						</view>
					</view>
				</view>
			</view>

			<!-- 无数据提示 -->
			<view class="empty-data" v-if="postList.length === 0 && !isLoading">
				<image src="/static/empty.png" mode="aspectFit" class="empty-icon"></image>
				<text class="empty-text">该用户还没有发布帖子</text>
				<text class="empty-tips">快去邀请TA分享精彩内容吧</text>
			</view>

			<!-- 加载中提示 -->
			<view class="loading-container" v-if="isLoading">
				<view class="loading-spinner"></view>
				<text class="loading-text">加载中...</text>
			</view>
		</view>
	</view>
</template>

<script>
	import api from '@/api/index.js';

	export default {
		data() {
			return {
				userId: null,
				userProfile: null,
				postsData: null,
				postList: [],
				isLoading: false,
				page: 1,
				pageSize: 20,
				hasMore: true
			};
		},
		onLoad(options) {
			// 获取用户ID
			if (options.userId) {
				this.userId = parseInt(options.userId);
				this.loadUserProfileData();
			} else {
				uni.showToast({
					title: '用户ID不存在',
					icon: 'none'
				});
				// 延迟返回上一页
				setTimeout(() => {
					uni.navigateBack();
				}, 1500);
			}
		},
		onReachBottom() {
			// 上拉加载更多帖子
			this.loadMorePosts();
		},
		onPullDownRefresh() {
			// 下拉刷新
			this.refreshData();
		},
		methods: {
			// 加载用户主页数据
			async loadUserProfileData() {
				if (this.isLoading) return;
				
				this.isLoading = true;
				
				try {
					const res = await api.userProfile.getUserProfileData(this.userId, this.page, this.pageSize);
					
					if (res && res.code === 200 && res.data) {
						// 设置用户信息
						this.userProfile = res.data.profile;
						
						// 设置帖子数据
						this.postsData = res.data.posts;
						if (res.data.posts && res.data.posts.list) {
							if (this.page === 1) {
								this.postList = res.data.posts.list;
							} else {
								this.postList = [...this.postList, ...res.data.posts.list];
							}
							
							// 更新分页信息
							this.hasMore = res.data.posts.pagination.has_more;
						}
					} else {
						uni.showToast({
							title: res?.message || '获取用户信息失败',
							icon: 'none'
						});
					}
				} catch (error) {
					console.error('获取用户主页数据失败:', error);
					uni.showToast({
						title: '网络请求失败',
						icon: 'none'
					});
				} finally {
					this.isLoading = false;
					uni.stopPullDownRefresh();
				}
			},

			// 加载更多帖子
			loadMorePosts() {
				if (this.isLoading || !this.hasMore) return;

				this.page++;
				this.loadMoreUserPosts();
			},

			// 仅加载用户帖子（用于分页）
			async loadMoreUserPosts() {
				if (this.isLoading) return;
				
				this.isLoading = true;
				
				try {
					const res = await api.userProfile.getUserPosts(this.userId, this.page, this.pageSize);
					
					if (res && res.code === 200 && res.data) {
						if (res.data.list && res.data.list.length > 0) {
							this.postList = [...this.postList, ...res.data.list];
						}
						
						// 更新分页信息
						this.hasMore = res.data.pagination.has_more;
					}
				} catch (error) {
					console.error('加载更多帖子失败:', error);
					this.page--; // 失败时回退页码
				} finally {
					this.isLoading = false;
				}
			},

			// 刷新数据
			refreshData() {
				this.page = 1;
				this.hasMore = true;
				this.postList = [];
				this.loadUserProfileData();
			},

			// 跳转到帖子详情页
			goToDetail(post) {
				uni.navigateTo({
					url: `/pages/post/detail?id=${post.id}`
				});
			},

			// 获取头像URL
			getAvatarUrl(avatar) {
				if (!avatar) {
					return '/static/logo.png';
				}

				if (avatar.startsWith('http://') || avatar.startsWith('https://')) {
					return avatar;
				}

				if (avatar.startsWith('/')) {
					try {
						const baseApiUrl = 'https://api.zwolno.icu';
						return baseApiUrl + avatar;
					} catch (error) {
						console.error('获取API基础URL失败:', error);
					}
				}

				return '/static/logo.png';
			},

			// 格式化加入时间
			formatJoinTime(timeStr) {
				if (!timeStr) return '';
				
				const date = new Date(timeStr);
				const year = date.getFullYear();
				const month = String(date.getMonth() + 1).padStart(2, '0');
				
				return `${year}年${month}月`;
			},

			// 格式化时间
			formatTime(timestamp) {
				if (!timestamp) return '未知时间';

				const postTime = new Date(timestamp).getTime();
				const now = new Date().getTime();
				const diff = now - postTime;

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
					const date = new Date(postTime);
					return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
				}
			}
		}
	}
</script>

<style lang="scss" scoped>
	.user-profile {
		background-color: #f5f9fc;
		background-repeat: repeat;
		min-height: 100vh;
		position: relative;
		box-sizing: border-box;
		overflow-x: hidden;
		padding-bottom: 20rpx;

		&::before {
			content: '';
			position: fixed;
			top: 0;
			left: 0;
			right: 0;
			height: 400rpx;
			background: linear-gradient(180deg, rgba(30, 136, 229, 0.1) 0%, rgba(30, 136, 229, 0) 100%);
			pointer-events: none;
			z-index: 1;
		}

		.backdrop {
			width: 100%;
			height: 400rpx;
			background-image: url('/static/subscribe/1.png');
			background-size: cover;
			background-position: center;
			position: relative;
			animation: fadeIn 1.5s ease-in-out;

			@keyframes fadeIn {
				from {
					opacity: 0;
					transform: scale(1.1);
				}

				to {
					opacity: 1;
					transform: scale(1);
				}
			}

			&-overlay {
				position: absolute;
				top: 0;
				left: 0;
				right: 0;
				bottom: 0;
				background: linear-gradient(to bottom,
						rgba(0, 0, 0, 0.2) 0%,
						rgba(0, 0, 0, 0.3) 50%,
						rgba(0, 0, 0, 0.4) 100%);
			}
		}

		.user {
			margin: 0 30rpx;
			margin-top: -120rpx;
			display: flex;
			align-items: center;
			position: relative;
			z-index: 10;
			background: rgba(255, 255, 255, 0.95);
			backdrop-filter: blur(20px);
			border-radius: 24rpx;
			padding: 24rpx 30rpx;
			box-shadow: 0 8rpx 32rpx rgba(30, 136, 229, 0.15);
			border: 1rpx solid rgba(30, 136, 229, 0.1);
			transform: translateY(0);
			transition: all 0.3s ease;
			position: relative;
			overflow: hidden;

			&::before {
				content: '';
				position: absolute;
				top: 0;
				left: 0;
				right: 0;
				height: 4rpx;
				background: linear-gradient(90deg,
						transparent 0%,
						rgba(30, 136, 229, 0.3) 50%,
						transparent 100%);
			}

			.avatar-container {
				position: relative;
				width: 130rpx;
				height: 130rpx;

				.avatar {
					width: 120rpx;
					height: 120rpx;
					border-radius: 50%;
					overflow: hidden;
					border: 4rpx solid #1E88E5;
					box-shadow: 0 4rpx 16rpx rgba(30, 136, 229, 0.2);
					position: absolute;
					top: 5rpx;
					left: 5rpx;
					z-index: 2;
					transition: all 0.3s ease;
					background-color: #f5f9fc;
					background-image: url('/static/logo.png');
					background-size: cover;
					background-position: center;

					image {
						width: 100%;
						height: 100%;
						object-fit: cover;
					}
				}

				.avatar-border {
					position: absolute;
					top: 0;
					left: 0;
					width: 130rpx;
					height: 130rpx;
					border-radius: 50%;
					background: linear-gradient(135deg, #1E88E5, #3498DB, #1E88E5);
					z-index: 1;
					animation: rotate 8s linear infinite;
					box-shadow: 0 0 20rpx rgba(30, 136, 229, 0.3);

					&::before {
						content: '';
						position: absolute;
						top: -2rpx;
						left: -2rpx;
						right: -2rpx;
						bottom: -2rpx;
						border-radius: 50%;
						background: linear-gradient(135deg,
								rgba(255, 255, 255, 0.2) 0%,
								rgba(255, 255, 255, 0) 50%,
								rgba(255, 255, 255, 0.2) 100%);
					}
				}
			}

			.content {
				margin-left: 24rpx;
				flex: 1;

				.name {
					font-size: 36rpx;
					font-weight: 600;
					color: #333333;
					margin-bottom: 16rpx;
					text-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
					font-family: "微软雅黑", "Microsoft YaHei", sans-serif;
					position: relative;
					display: inline-block;

					&::after {
						content: '';
						position: absolute;
						bottom: -4rpx;
						left: 0;
						width: 100%;
						height: 2rpx;
						background: linear-gradient(90deg,
								transparent 0%,
								rgba(30, 136, 229, 0.3) 50%,
								transparent 100%);
					}
				}

				.user-stats {
					display: flex;
					align-items: center;
					margin-bottom: 12rpx;

					.stat-item {
						display: flex;
						flex-direction: column;
						align-items: center;
						margin-right: 32rpx;
						
						.stat-number {
							font-size: 28rpx;
							font-weight: 600;
							color: #1E88E5;
							margin-bottom: 4rpx;
						}
						
						.stat-label {
							font-size: 22rpx;
							color: #666;
						}
					}
				}

				.join-time {
					font-size: 24rpx;
					color: #999;
					margin-top: 8rpx;
				}
			}
		}

		.posts-header {
			margin: 40rpx 30rpx 20rpx;
			display: flex;
			justify-content: space-between;
			align-items: center;
			padding: 20rpx 24rpx;
			background: rgba(255, 255, 255, 0.95);
			backdrop-filter: blur(10px);
			border-radius: 16rpx;
			box-shadow: 0 4rpx 16rpx rgba(30, 136, 229, 0.1);

			.posts-title {
				display: flex;
				align-items: center;
				font-size: 32rpx;
				font-weight: 600;
				color: #333;

				.title-icon {
					margin-right: 12rpx;
					font-size: 36rpx;
				}
			}

			.posts-count {
				font-size: 26rpx;
				color: #1E88E5;
				background: rgba(30, 136, 229, 0.1);
				padding: 8rpx 16rpx;
				border-radius: 20rpx;
			}
		}

		.posts-container {
			margin: 0 20rpx;

			.posts {
				&.grid {
					display: grid;
					grid-template-columns: repeat(2, 1fr); /* 两列等宽布局 */
					gap: 20rpx; /* 统一间距 */
					padding: 0;
					width: 100%;
					box-sizing: border-box;
					margin: 0 auto;
					min-height: 400rpx;
					align-items: start; /* 让每行的项目顶部对齐 */
					/* Grid布局会按照从左到右，从上到下的顺序排列 */
					
					.post-item {
						width: 100%;
						/* 移除break-inside属性，Grid不需要 */
						margin-bottom: 0; /* Grid布局使用gap统一控制间距 */
						background-color: #FFFFFF;
						backdrop-filter: blur(10px);
						border-radius: 16rpx;
						padding: 0;
						box-shadow: 0 4rpx 16rpx rgba(30, 136, 229, 0.1);
						border: none;
						transition: all 0.3s ease;
						animation: slideUp 0.5s ease-out;
						position: relative;
						overflow: hidden;
						display: flex; /* 改为flex布局，更好控制内部元素 */
						flex-direction: column; /* 垂直排列内部元素 */
						box-sizing: border-box;
						/* 移除height: fit-content，让Grid自动处理 */

						&::before {
							content: '';
							position: absolute;
							top: 0;
							left: 0;
							right: 0;
							height: 3rpx;
							background: linear-gradient(90deg,
									transparent 0%,
									rgba(30, 136, 229, 0.5) 50%,
									transparent 100%);
						}

						&:active {
							transform: translateY(2rpx);
							box-shadow: 0 2rpx 8rpx rgba(30, 136, 229, 0.15);
						}

						.post-cover {
							width: 100%;
							height: 180rpx;
							overflow: hidden;
							border-radius: 16rpx 16rpx 0 0;
							
							image {
								width: 100%;
								height: 100%;
								object-fit: cover;
							}
						}

						.post-title {
							font-size: 28rpx;
							font-weight: 600;
							color: #333;
							padding: 16rpx 16rpx 12rpx;
							line-height: 1.3;
							font-family: "微软雅黑", "Microsoft YaHei", sans-serif;
							display: -webkit-box;
							-webkit-box-orient: vertical;
							-webkit-line-clamp: 2;
							overflow: hidden;
							flex-grow: 0;
							
							&.no-image {
								margin-top: 16rpx;
								padding-top: 5rpx;
							}
						}
						
						.post-summary {
							padding: 0 16rpx 12rpx;
							font-size: 24rpx;
							color: #666;
							line-height: 1.5;
							display: -webkit-box;
							-webkit-box-orient: vertical;
							-webkit-line-clamp: 3;
							overflow: hidden;
							flex-grow: 1;
							min-height: 80rpx;
						}

						.post-info-bar {
							display: flex;
							justify-content: space-between;
							align-items: center;
							border-top: 1rpx solid rgba(30, 136, 229, 0.1);
							padding: 12rpx 16rpx;
							margin-top: auto;
							
							.post-time {
								font-size: 20rpx;
								color: #999;
							}

							.post-stats {
								display: flex;
								align-items: center;
								
								.stat {
									display: flex;
									align-items: center;
									font-size: 20rpx;
									color: #999;
									margin-left: 16rpx;
									
									uni-icons {
										margin-right: 4rpx;
									}
								}
							}
						}
					}
				}
			}

			.empty-data {
				display: flex;
				flex-direction: column;
				align-items: center;
				justify-content: center;
				padding: 100rpx 0;
				width: 100%;
				position: relative;
				grid-column: 1 / -1; /* 在Grid布局中跨越所有列 */
				
				.empty-icon {
					width: 200rpx;
					height: 200rpx;
					margin-bottom: 30rpx;
					opacity: 0.7;
				}
				
				.empty-text {
					font-size: 32rpx;
					color: #999;
					margin-bottom: 16rpx;
					text-align: center;
					width: 100%;
				}
				
				.empty-tips {
					font-size: 26rpx;
					color: #1E88E5;
					text-align: center;
					width: 100%;
				}
			}

			.loading-container {
				display: flex;
				justify-content: center;
				align-items: center;
				padding: 60rpx 0;
				grid-column: 1 / -1; /* 在Grid布局中跨越所有列 */
				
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
		}
	}

	@keyframes rotate {
		0% {
			transform: rotate(0deg);
		}
		100% {
			transform: rotate(360deg);
		}
	}

	@keyframes slideUp {
		from {
			opacity: 0;
			transform: translateY(20rpx);
		}
		to {
			opacity: 1;
			transform: translateY(0);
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
</style>