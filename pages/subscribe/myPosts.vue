<template>
	<view class="my-posts">
		<!-- 顶部栏 -->
		<view class="header" :style="{ paddingTop: statusBarHeight + 'px' }">
			<view class="back" @tap="goBack">
				<uni-icons type="arrow-left" size="24" color="#1E88E5"></uni-icons>
			</view>
			<text class="title">我的帖子</text>
			<view class="placeholder"></view>
		</view>
		
		<!-- 帖子列表 -->
		<view class="posts-container" :style="{ paddingTop: statusBarHeight + 88 + 'px' }">
			<!-- 空状态 -->
			<view class="empty" v-if="postList.length === 0 && !isLoading">
				<image src="/static/forum/empty.png" mode="aspectFit"></image>
				<text>还没有发布过帖子哦~</text>
				<button class="create-btn" @tap="createPost">去发布</button>
			</view>
			
			<!-- 帖子列表 -->
			<view class="posts" v-else>
				<view class="post-item" v-for="(item, index) in postList" :key="index">
					<!-- 可点击区域 -->
					<view class="post-content" @tap="goToDetail(item)">
						<view class="post-header">
							<view class="post-user">
								<image class="post-avatar"
									:src="item.avatar ? getAvatarUrl(item.avatar) : '/static/logo.png'"
									mode="aspectFill"
									@error="e => e.target.src = '/static/logo.png'">
								</image>
								<view class="post-info">
									<view class="post-username">{{ item.username || '文化爱好者' }}</view>
									<view class="post-time">{{ item.time || '2小时前' }}</view>
								</view>
							</view>
							<view class="post-tags">
								<view class="post-tag" v-if="item.isTop">置顶</view>
								<view class="post-tag essence" v-if="item.isEssence">精华</view>
								<view class="post-tag category">{{ item.category || '景点攻略' }}</view>
							</view>
						</view>

						<view class="post-content">
							<view class="post-title">{{ item.title || '晋祠游览攻略，千年古建筑的魅力所在' }}</view>
							<view class="post-text">
								{{ item.content || '晋祠是中国现存最早的皇家园林，始建于北魏，距今已有1400多年历史。这里有着众多国宝级文物和建筑，如难老泉、侍女像、圣母像等，值得细细品味...' }}
							</view>
						</view>

						<view class="post-images" v-if="item.images && item.images.length">
							<image v-for="(img, imgIndex) in item.images.slice(0, 3)" :key="imgIndex" :src="img"
								mode="aspectFill"></image>
						</view>
					</view>

					<!-- 底部操作栏 -->
					<view class="post-footer">
						<!-- 数据统计 -->
						<view class="post-stats">
							<view class="stat-item">
								<uni-icons type="eye" size="14" color="#999"></uni-icons>
								<text>{{ item.viewCount || 0 }}</text>
						</view>
							<view class="stat-item">
								<uni-icons type="heart" size="14" color="#999"></uni-icons>
								<text>{{ item.likes || 0 }}</text>
							</view>
							<view class="stat-item">
								<uni-icons type="chat" size="14" color="#999"></uni-icons>
							<text>{{ item.comments || 0 }}</text>
						</view>
						</view>
						<view class="spacer"></view>
						<view class="action edit" @tap.stop="editPost(item)">
							<uni-icons type="compose" size="18" color="#FFFFFF"></uni-icons>
							<text>编辑</text>
						</view>
						<view class="action delete" @tap.stop="deletePost(item)">
							<uni-icons type="trash" size="18" color="#ff5a5f"></uni-icons>
							<text>删除</text>
						</view>
					</view>
				</view>
			</view>
			
			<!-- 加载更多 -->
			<view class="load-more" v-if="postList.length > 0" @tap="loadMorePosts">
				<text>{{ isLoading ? '加载中...' : hasMore ? '上拉加载更多' : '没有更多了' }}</text>
			</view>
		</view>
	</view>
</template>

<script>
	import api from '@/api/index.js';

	export default {
		data() {
			return {
				postList: [],
				isLoading: false,
				page: 1,
				pageSize: 10,
				userInfo: null,
				hasMore: true,
				statusBarHeight: 20
			};
		},
		onLoad() {
			// 获取状态栏高度
			this.getStatusBarHeight();
			// 获取用户信息
			this.getUserInfo();
			// 获取帖子数据
			this.loadPosts();
		},
		methods: {
			// 获取状态栏高度
			getStatusBarHeight() {
				// 获取系统信息
				const systemInfo = uni.getSystemInfoSync();
				// 设置状态栏高度（单位px）
				this.statusBarHeight = systemInfo.statusBarHeight || 20;
			},
			// 获取用户信息
			getUserInfo() {
				try {
					const userInfoStr = uni.getStorageSync('userInfo');
					
					if (userInfoStr) {
						this.userInfo = JSON.parse(userInfoStr);
						console.log('用户信息:', this.userInfo);
					} else {
						// 如果未登录，跳转到登录页面
						uni.showToast({
							title: '请先登录',
							icon: 'none'
						});
						
						setTimeout(() => {
							uni.navigateTo({
								url: '/pages/login/login'
							});
						}, 1500);
					}
				} catch (e) {
					console.error('获取用户信息失败:', e);
				}
			},
			
			// 加载帖子数据
			loadPosts() {
				if (!this.userInfo || !this.userInfo.id) {
					uni.showToast({
						title: '请先登录',
						icon: 'none'
					});
					return;
				}
				
				this.isLoading = true;
				
				// 准备请求参数
				const params = {
					userId: this.userInfo.id,
					page: this.page,
					pageSize: this.pageSize
				};
				
				// 调用API获取帖子数据
				api.forum.getMyPosts(params)
					.then(res => {
						console.log('获取我的帖子结果:', res);
						
						if (res && res.code === 200 && res.data && res.data.list) {
							const posts = res.data.list.map(post => ({
								id: post.id,
								title: post.title,
								content: post.content,
								// 处理图片 - 如果images字段是JSON字符串，则解析
								images: post.images ? 
									(typeof post.images === 'string' ? JSON.parse(post.images) : post.images) : 
									(post.cover_image ? [post.cover_image] : []),
								username: post.user_name || '文化爱好者',
								avatar: post.user_avatar || '/static/logo.png',
								time: this.formatTime(new Date(post.create_time).getTime()),
								category: post.category_name || '文化分享',
								likes: post.like_count || 0,
								comments: post.reply_count || 0,
								isLiked: false,
								isFavorited: false,
								isTop: post.is_top === 1,
								isEssence: post.is_essence === 1,
								viewCount: post.view_count || 0
							}));

							// 首次加载或刷新时替换数据，加载更多时追加数据
							if (this.page === 1) {
								this.postList = posts;
							} else {
								this.postList = [...this.postList, ...posts];
							}

							// 判断是否还有更多数据
							const total = res.data.total || 0;
							this.hasMore = this.postList.length < total;

							// 检查点赞状态
							this.checkPostsLikeStatus();
						} else {
							if (this.page === 1) {
								this.postList = [];
							}
							
							uni.showToast({
								title: res?.msg || '获取帖子失败',
								icon: 'none'
							});
						}
					})
					.catch(err => {
						console.error('获取帖子列表失败:', err);
						uni.showToast({
							title: '网络请求失败',
							icon: 'none'
						});
					})
					.finally(() => {
						this.isLoading = false;
						uni.stopPullDownRefresh();
					});
			},
			
			// 检查用户对每个帖子的点赞状态
			async checkPostsLikeStatus() {
				if (!this.userInfo) return;
				
				// 对每个帖子检查点赞状态
				for (const post of this.postList) {
					try {
						const res = await api.forum.checkLikeStatus(post.id, this.userInfo.id);
						if (res && res.code === 200 && res.data) {
							post.isLiked = res.data.liked === true;
						}
					} catch (error) {
						// 忽略错误，默认为未点赞
					}
				}
			},
			
			// 格式化时间
			formatTime(timestamp) {
				if (!timestamp) return '未知时间';

				const now = new Date().getTime();
				const diff = now - timestamp;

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
					const date = new Date(timestamp);
					return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
				}
			},
			
			// 获取头像URL
			getAvatarUrl(avatar) {
				// 如果是完整的URL，直接返回
				if (avatar && (avatar.startsWith('http://') || avatar.startsWith('https://'))) {
					return avatar;
				}

				// 如果是相对路径，拼接基础URL
				if (avatar && avatar.startsWith('/')) {
					// 使用固定的API基础URL，确保头像能正确显示
					const baseApiUrl = 'http://192.168.194.9:8080';
					return baseApiUrl + avatar;
				}

				// 返回默认头像
				return '/static/logo.png';
			},
			
			// 返回上一页
			goBack() {
				uni.navigateBack();
			},
			
			// 创建帖子
			createPost() {
				uni.navigateTo({
					url: '/pages/post/create'
				});
			},
			
			// 点赞帖子
			async likePost(post) {
				try {
					// 显示加载中
					uni.showLoading({
						title: '处理中...'
					});

					// 调用API进行点赞或取消点赞操作
					let res;
					if (!post.isLiked) {
						// 点赞操作
						res = await api.forum.likePost(post.id, this.userInfo.id);
					} else {
						// 取消点赞操作
						res = await api.forum.unlikePost(post.id, this.userInfo.id);
					}

					if (res && res.code === 200) {
						// 更新帖子点赞状态
						post.isLiked = !post.isLiked;
						if (post.isLiked) {
							post.likes++;
						} else {
							post.likes--;
						}

						// 显示操作结果
						uni.showToast({
							title: post.isLiked ? '点赞成功' : '取消点赞',
							icon: 'success'
						});
					} else {
						uni.showToast({
							title: res?.msg || '操作失败',
							icon: 'none'
						});
					}
				} catch (error) {
					console.error('点赞操作失败:', error);
					uni.showToast({
						title: '操作失败，请稍后重试',
						icon: 'none'
					});
				} finally {
					uni.hideLoading();
				}
			},
			
			// 查看评论
			commentPost(post) {
				uni.navigateTo({
					url: `/pages/post/detail?id=${post.id}&tab=comment`
				});
			},
			
			// 编辑帖子
			editPost(post) {
				uni.navigateTo({
					url: `/pages/post/edit?id=${post.id}`
				});
			},
			
			// 删除帖子
			deletePost(post) {
				uni.showModal({
					title: '确认删除',
					content: '确定要删除这篇帖子吗？此操作不可恢复。',
					success: async (res) => {
						if (res.confirm) {
							try {
								uni.showLoading({
									title: '删除中...'
								});
								
								// 传递用户ID以进行权限验证
								const result = await api.forum.deletePost(post.id, this.userInfo.id);
								
								if (result && result.code === 200) {
									// 删除成功，从列表中移除
									this.postList = this.postList.filter(item => item.id !== post.id);
									
									uni.showToast({
										title: '删除成功',
										icon: 'success'
									});
								} else {
									uni.showToast({
										title: result?.msg || '删除失败',
										icon: 'none'
									});
								}
							} catch (error) {
								console.error('删除帖子失败:', error);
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
			
			// 跳转到帖子详情
			goToDetail(post) {
				uni.navigateTo({
					url: `/pages/post/detail?id=${post.id}`
				});
			},
			
			// 加载更多
			loadMorePosts() {
				if (this.isLoading || !this.hasMore) return;
				
				this.page++;
				this.loadPosts();
			},
		},
		// 下拉刷新
		onPullDownRefresh() {
			this.page = 1;
			this.loadPosts();
		},
		// 上拉加载更多
		onReachBottom() {
			this.loadMorePosts();
		}
	}
</script>

<style lang="scss">
	.my-posts {
		background-color: #f8faff;
		background: linear-gradient(135deg, #f0f5ff 0%, #e6f7ff 100%);
		min-height: 100vh;
		padding-bottom: 30rpx;
		
		.header {
			position: fixed;
			top: 0;
			left: 0;
			right: 0;
			height: 88rpx;
			display: flex;
			align-items: center;
			justify-content: space-between;
			background-color: rgba(255, 255, 255, 0.95);
			backdrop-filter: blur(20px);
			z-index: 100;
			box-shadow: 0 2rpx 10rpx rgba(30, 136, 229, 0.1);
			border-bottom: 1rpx solid rgba(30, 136, 229, 0.1);
			
			.back {
				width: 88rpx;
				height: 88rpx;
				display: flex;
				align-items: center;
				justify-content: center;
				transition: opacity 0.3s ease;
				
				&:active {
					opacity: 0.7;
				}
			}
			
			.title {
				font-size: 32rpx;
				font-weight: bold;
				color: #1E88E5;
			}
			
			.placeholder {
				width: 88rpx;
			}
		}
		
		.posts-container {
			padding: 0 20rpx;
			
			.empty {
				height: 60vh;
				display: flex;
				flex-direction: column;
				align-items: center;
				justify-content: center;
				
				image {
					width: 200rpx;
					height: 200rpx;
					margin-bottom: 20rpx;
					opacity: 0.6;
				}
				
				text {
					font-size: 28rpx;
					color: #666666;
					margin-bottom: 30rpx;
				}
				
				.create-btn {
					width: 240rpx;
					height: 80rpx;
					background: linear-gradient(135deg, #1E88E5, #3498DB);
					color: #fff;
					font-size: 28rpx;
					border-radius: 40rpx;
					display: flex;
					align-items: center;
					justify-content: center;
					box-shadow: 0 4rpx 16rpx rgba(30, 136, 229, 0.3);
					border: none;
					transition: all 0.3s ease;
					
					&:active {
						transform: scale(0.95);
						box-shadow: 0 2rpx 8rpx rgba(30, 136, 229, 0.2);
					}
				}
			}
			
			.posts {
				.post-item {
					background-color: #FFFFFF;
					border-radius: 20rpx;
					padding: 30rpx;
					margin-bottom: 30rpx;
					box-shadow: 0 4rpx 16rpx rgba(30, 136, 229, 0.1);
					border: 1rpx solid rgba(30, 136, 229, 0.1);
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

					&:active {
						transform: translateY(2rpx);
						box-shadow: 0 2rpx 8rpx rgba(30, 136, 229, 0.05);
					}

					.post-header {
						display: flex;
						justify-content: space-between;
						align-items: center;
						margin-bottom: 20rpx;
						position: relative;

						&::after {
							content: '';
							position: absolute;
							bottom: -10rpx;
							left: 0;
							right: 0;
							height: 1rpx;
							background: linear-gradient(90deg,
									transparent 0%,
									rgba(30, 136, 229, 0.2) 50%,
									transparent 100%);
						}

						.post-user {
							display: flex;
							align-items: center;

							.post-avatar {
								width: 80rpx;
								height: 80rpx;
								border-radius: 50%;
								margin-right: 16rpx;
								border: 2rpx solid #1E88E5;
								box-shadow: 0 2rpx 8rpx rgba(30, 136, 229, 0.2);
								position: relative;
								overflow: hidden;
								background-color: #f5f9fc; /* 添加背景色 */
								background-image: url('/static/logo.png'); /* 添加默认背景图片 */
								background-size: cover; /* 确保背景图片覆盖整个区域 */
								background-position: center; /* 居中背景图片 */

								&::before {
									content: '';
									position: absolute;
									top: 0;
									left: 0;
									right: 0;
									bottom: 0;
									border-radius: 50%;
									background: linear-gradient(45deg,
											rgba(255, 255, 255, 0.1) 0%,
											rgba(255, 255, 255, 0) 50%,
											rgba(255, 255, 255, 0.1) 100%);
								}
							}

							.post-info {
								.post-username {
									font-size: 28rpx;
									font-weight: 500;
									color: #333333;
									text-shadow: 0 1px 1px rgba(0, 0, 0, 0.05);
									position: relative;
									display: inline-block;

									&::after {
										content: '';
										position: absolute;
										bottom: -2rpx;
										left: 0;
										width: 100%;
										height: 1rpx;
										background: linear-gradient(90deg,
												transparent 0%,
												rgba(30, 136, 229, 0.3) 50%,
												transparent 100%);
									}
								}

								.post-time {
									font-size: 22rpx;
									color: #999999;
									margin-top: 4rpx;
								}
							}
						}

						.post-tags {
							display: flex;
							align-items: center;

							.post-tag {
								padding: 6rpx 16rpx;
								background-color: rgba(30, 136, 229, 0.1);
								border-radius: 20rpx;
								margin-right: 10rpx;
								font-size: 22rpx;
								color: #1E88E5;
								white-space: nowrap;
								backdrop-filter: blur(5px);
								border: 1rpx solid rgba(30, 136, 229, 0.2);
								position: relative;
								overflow: hidden;

								&::before {
									content: '';
									position: absolute;
									top: 0;
									left: 0;
									right: 0;
									bottom: 0;
									background: linear-gradient(45deg,
											rgba(255, 255, 255, 0.1) 0%,
											rgba(255, 255, 255, 0) 50%,
											rgba(255, 255, 255, 0.1) 100%);
								}

								&.essence {
									background: linear-gradient(135deg, #1E88E5, #3498DB);
									color: #fff;
									box-shadow: 0 2rpx 8rpx rgba(30, 136, 229, 0.2);
								}

								&.category {
									background: linear-gradient(135deg, #1E88E5, #3498DB);
									color: #fff;
									box-shadow: 0 2rpx 8rpx rgba(30, 136, 229, 0.2);
								}
							}
						}
					}

					.post-content {
						margin-bottom: 20rpx;

						.post-title {
							font-size: 32rpx;
							font-weight: 600;
							color: #333333;
							margin-bottom: 16rpx;
							line-height: 1.4;
							text-shadow: 0 1px 1px rgba(0, 0, 0, 0.05);
							position: relative;
							padding-left: 20rpx;

							&::before {
								content: '';
								position: absolute;
								left: 0;
								top: 50%;
								transform: translateY(-50%);
								width: 4rpx;
								height: 32rpx;
								background: #1E88E5;
								border-radius: 2rpx;
							}
						}

						.post-text {
							font-size: 28rpx;
							color: #666666;
							line-height: 1.8;
							display: -webkit-box;
							-webkit-box-orient: vertical;
							-webkit-line-clamp: 3;
							overflow: hidden;
							text-indent: 2em;
							letter-spacing: 1rpx;
							text-shadow: 0 1px 1px rgba(0, 0, 0, 0.05);
							position: relative;
							padding: 10rpx 0;

							&::before {
								content: '';
								position: absolute;
								left: 0;
								top: 0;
								width: 100%;
								height: 1rpx;
								background: linear-gradient(90deg,
										transparent 0%,
										rgba(30, 136, 229, 0.2) 50%,
										transparent 100%);
							}

							&::after {
								content: '';
								position: absolute;
								left: 0;
								bottom: 0;
								width: 100%;
								height: 1rpx;
								background: linear-gradient(90deg,
										transparent 0%,
										rgba(30, 136, 229, 0.2) 50%,
										transparent 100%);
							}
						}
					}

					.post-images {
						display: flex;
						margin-bottom: 20rpx;
						gap: 10rpx;

						image {
							width: 210rpx;
							height: 160rpx;
							border-radius: 12rpx;
							object-fit: cover;
							box-shadow: 0 2rpx 8rpx rgba(30, 136, 229, 0.1);
							transition: all 0.3s ease;
							border: 1rpx solid rgba(30, 136, 229, 0.1);
							position: relative;
							overflow: hidden;

							&::before {
								content: '';
								position: absolute;
								top: 0;
								left: 0;
								right: 0;
								bottom: 0;
								background: linear-gradient(45deg,
										rgba(255, 255, 255, 0.1) 0%,
										rgba(255, 255, 255, 0) 50%,
										rgba(255, 255, 255, 0.1) 100%);
							}

							&:active {
								transform: scale(1.02);
							}
						}
					}

					.post-footer {
						display: flex;
						justify-content: space-between;
						align-items: center;
						border-top: 2rpx solid rgba(30, 136, 229, 0.1);
						padding-top: 20rpx;
						gap: 20rpx;
						
						.post-stats {
							display: flex;
							align-items: center;
							
							.stat-item {
								display: flex;
								align-items: center;
								margin-right: 20rpx;
								
								uni-icons {
									margin-right: 4rpx;
								}
								
								text {
									font-size: 24rpx;
									color: #999;
								}
							}
						}

						.spacer {
							flex: 1;
						}

						.action {
							display: flex;
							align-items: center;
							font-size: 24rpx;
							padding: 10rpx 24rpx;
							border-radius: 30rpx;
							transition: all 0.3s ease;
							backdrop-filter: blur(5px);
							position: relative;
							overflow: hidden;

							uni-icons {
								margin-right: 8rpx;
							}

							&:active {
								transform: scale(0.95);
							}
							
							&.edit {
								background: linear-gradient(135deg, #1E88E5, #3498DB);
								color: #fff;
								box-shadow: 0 2rpx 8rpx rgba(30, 136, 229, 0.2);
								
								&:active {
									box-shadow: 0 1rpx 4rpx rgba(30, 136, 229, 0.1);
								}
							}
							
							&.delete {
								background-color: rgba(255, 90, 95, 0.1);
								border: 1rpx solid rgba(255, 90, 95, 0.2);
								color: #ff5a5f;
								
								&:active {
									background-color: rgba(255, 90, 95, 0.2);
								}
							}
						}
					}
				}
			}
			
			.load-more {
				text-align: center;
				padding: 30rpx 0;
				color: #1E88E5;
				font-size: 26rpx;
				transition: opacity 0.3s ease;
				position: relative;

				&::before {
					content: '';
					position: absolute;
					top: 50%;
					left: 50%;
					transform: translate(-50%, -50%);
					width: 200rpx;
					height: 1rpx;
					background: linear-gradient(90deg,
							transparent 0%,
							rgba(30, 136, 229, 0.3) 50%,
							transparent 100%);
					z-index: 0;
				}

				text {
					position: relative;
					z-index: 1;
					background: #f8faff;
					padding: 0 20rpx;
				}

				&:active {
					opacity: 0.7;
				}
			}
		}
	}
</style>