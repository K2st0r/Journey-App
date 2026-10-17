<template>
	<view class="post-detail">
		<!-- 顶部导航栏 -->
		<view class="nav-bar" :style="{ paddingTop: statusBarHeight + 'px' }">
			<view class="left" @tap="goBack">
				<uni-icons type="left" size="20" color="#333"></uni-icons>
			</view>
			<view class="user-info">
				<image class="avatar" :src="getAvatarUrl(post.userAvatar)" mode="aspectFill"
					@error="e => e.target.src = '/static/logo.png'"></image>
				<text class="name">{{ post.userName || '文化爱好者' }}</text>
				<view class="profile-btn" @tap="goToUserProfile" v-if="post.userId">
					<text>Ta的主页</text>
				</view>
			</view>
			<view class="right"></view>
			</view>

		<!-- 内容区域 -->
		<scroll-view scroll-y="true" class="content-area" :style="{ paddingTop: statusBarHeight + 44 + 'px' }">
			<!-- 图片轮播，只有当有图片时才显示 -->
			<view class="swiper-container" v-if="post.images && post.images.length">
				<swiper class="post-swiper" 
					:indicator-dots="true" indicator-color="rgba(255,255,255,0.4)" 
					indicator-active-color="#1E88E5" autoplay circular
					@change="onSwiperChange">
					<swiper-item v-for="(img, index) in post.images" :key="index" @tap="previewImage(index)">
						<image :src="getImageUrl(img)" :mode="getImageMode(img)" class="swiper-image"></image>
					</swiper-item>
				</swiper>
				<!-- 添加当前页/总页数指示器 -->
				<view class="swiper-indicator" v-if="post.images.length > 1">
					{{ currentSwiperIndex + 1 }}/{{ post.images.length }}
				</view>
			</view>

			<!-- 帖子标题和内容 -->
			<view class="post-main">
				<!-- 分类标签 -->
			<view class="tags">
				<view class="tag" v-if="post.isTop">置顶</view>
				<view class="tag essence" v-if="post.isEssence">精华</view>
				<view class="tag category">{{ post.categoryName }}</view>
			</view>
				
				<view class="title">{{ post.title }}</view>
				<view class="time">{{ formatTime(post.createTime) }}</view>
				<view class="content">{{ post.content }}</view>

			<!-- 帖子数据 -->
			<view class="stats">
				<view class="stat-item">
					<text class="value">{{ post.viewCount || 0 }}</text>
						<text class="label">阅读</text>
				</view>
				<view class="stat-item">
					<text class="value">{{ post.replyCount || 0 }}</text>
						<text class="label">评论</text>
				</view>
				<view class="stat-item">
					<text class="value">{{ post.likeCount || 0 }}</text>
						<text class="label">点赞</text>
				</view>
			</view>
		</view>

		<!-- 评论区 -->
			<view class="comments">
			<view class="section-title">评论 {{ post.replyCount || 0 }}</view>
			<!-- 评论列表 -->
			<view class="comment-list">
				<!-- 暂无评论提示 -->
				<view class="empty" v-if="!replies.length">
					<image src="/static/forum/empty.png" mode="aspectFit"></image>
					<text>暂无评论，快来抢沙发~</text>
				</view>
				<!-- 评论列表 -->
				<view class="comment-item" v-for="(reply, index) in replies" :key="reply.id">
					<view class="comment-user">
							<image class="avatar" :src="getAvatarUrl(reply.user_avatar || reply.userAvatar)" mode="aspectFill"
								@error="e => e.target.src = '/static/logo.png'"></image>
						<view class="info">
							<view class="name">{{ reply.user_name || reply.userName }}</view>
							<view class="time">{{ formatTime(reply.create_time || reply.createTime) }}</view>
						</view>
						<!-- 添加删除按钮，仅对评论作者显示 -->
						<view class="delete-btn" v-if="userInfo && userInfo.id == reply.user_id" @tap.stop="showDeleteReplyConfirm(reply)">
							<uni-icons type="trash" size="16" color="#ff4d4f"></uni-icons>
						</view>
					</view>
					<view class="comment-content">{{ reply.content }}</view>
					<view class="comment-actions">
						<view class="action" @tap="likeReply(reply)">
							<uni-icons :type="reply.isLiked ? 'heart-filled' : 'heart'" size="14" 
								:color="reply.isLiked ? '#4a90e2' : '#999'"></uni-icons>
							<text :style="{ color: reply.isLiked ? '#4a90e2' : '#999' }">{{ reply.like_count || 0 }}</text>
						</view>
						<view class="action" @tap="replyToComment(reply)">
							<uni-icons type="chat" size="14" color="#999"></uni-icons>
							<text>回复</text>
						</view>
					</view>
				</view>
				<!-- 加载更多 -->
				<view class="load-more" v-if="hasMore" @tap="loadMoreReplies">
					<text>{{ isLoadingMore ? '加载中...' : '加载更多' }}</text>
				</view>
			</view>
		</view>
		</scroll-view>

		<!-- 底部悬浮工具栏 -->
		<view class="tabbar">
			<view class="comment-box" @tap="showCommentInput">
				<text class="placeholder">写评论...</text>
			</view>
			<view class="action-btns">
				<view class="action-btn" @tap="likePost">
					<uni-icons :type="post.isLiked ? 'heart-filled' : 'heart'" size="24" 
						:color="post.isLiked ? '#1E88E5' : '#666'"></uni-icons>
					<text :style="{ color: post.isLiked ? '#1E88E5' : '#666' }">{{ post.likeCount || 0 }}</text>
				</view>
				<view class="action-btn" @tap="sharePost">
					<uni-icons type="redo" size="24" color="#666"></uni-icons>
					<text class="action-text">分享</text>
				</view>
				<view class="action-btn" @tap="favoritePost">
					<uni-icons :type="post.isFavorited ? 'star-filled' : 'star'" size="24" 
						:color="post.isFavorited ? '#1E88E5' : '#666'"></uni-icons>
					<text class="action-text" :style="{ color: post.isFavorited ? '#1E88E5' : '#666' }">收藏</text>
				</view>
			</view>
		</view>

		<!-- 评论输入弹框 -->
		<view class="comment-input" v-if="showInput">
			<input type="text" v-model="commentText" placeholder="写下你的评论..." focus />
			<button class="send-btn" :disabled="!commentText.trim()" @tap="submitComment">发送</button>
		</view>

		<!-- 删除回复确认弹窗 -->
		<uni-popup ref="deleteReplyPopup" type="dialog">
			<uni-popup-dialog
				type="warning"
				title="删除确认"
				content="确定要删除这条回复吗？此操作不可恢复。"
				:before-close="true"
				@confirm="deleteReply"
				@close="closeDeleteReplyPopup"
			></uni-popup-dialog>
		</uni-popup>
		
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
					<text class="close-icon">×</text>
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

	export default {
		data() {
			return {
				postId: null,
				post: {
					isFavorited: false // 添加收藏状态
				},
				replies: [], // 回复列表
				page: 1,
				pageSize: 10,
				hasMore: true,
				isLoadingMore: false,
				isLiked: false,
				isFavorited: false,
				showInput: false,
				commentText: '',
				userInfo: null,
				isAuthor: false,
				isEditing: false,
				editForm: {
					title: '',
					content: '',
					categoryId: null
				},
				selectedReply: null, // 添加选中的回复对象
				loading: false, // 添加加载状态
				replyToId: 0, // 回复目标ID，0表示直接回复帖子
				showSharePanel: false, // 控制分享面板显示
				showPoster: false, // 控制海报显示
				posterUrl: '', // 海报URL
				statusBarHeight: 20, // 状态栏高度
				currentSwiperIndex: 0, // 当前轮播图索引
				imageModesCache: {} // 缓存图片显示模式
			};
		},
		onLoad(options) {
			if (options.id) {
				this.postId = options.id;
				this.loadPostDetail();
			}
			this.getUserInfo();
			this.getStatusBarHeight();
			
			// 监听键盘高度变化
			uni.onKeyboardHeightChange(res => {
				console.log('键盘高度变化:', res.height);
				// 当键盘高度为0时，表示键盘已收起
				if (res.height === 0 && this.showInput) {
					// 延迟关闭，避免与其他操作冲突
					setTimeout(() => {
						this.showInput = false;
					}, 100);
				}
			});
		},
		
		// 页面卸载时取消监听
		onUnload() {
			uni.offKeyboardHeightChange();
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
			async getUserInfo() {
				try {
					const userInfoStr = uni.getStorageSync('userInfo');
					const token = uni.getStorageSync('token');

					if (!token || !userInfoStr) {
						this.userInfo = null;
						return;
					}

					try {
						const userInfo = JSON.parse(userInfoStr);
						if (userInfo && (userInfo.username || userInfo.nickname)) {
							this.userInfo = userInfo;
						} else {
							uni.removeStorageSync('userInfo');
							this.userInfo = null;
						}
					} catch (parseError) {
						uni.removeStorageSync('userInfo');
						this.userInfo = null;
					}
				} catch (e) {
					console.error('获取用户信息失败:', e);
					uni.showToast({
						title: '获取用户信息失败',
						icon: 'none'
					});
				}
			},

			// 收藏帖子
			async favoritePost() {
				if (!this.checkLogin()) return;

				try {
					uni.showLoading({ title: '处理中...' });
					
					// 调用收藏API
					let res;
					if (!this.post.isFavorited) {
						// 添加收藏
						res = await api.favorites.addFavorite(this.postId, 2); // 2表示论坛帖子类型
					} else {
						// 取消收藏
						res = await api.favorites.deleteFavorite(this.postId, 2); // 2表示论坛帖子类型
					}
					
					if (res && res.code === 200) {
						// 更新收藏状态
						this.post.isFavorited = !this.post.isFavorited;
						
						uni.showToast({
							title: this.post.isFavorited ? '收藏成功' : '取消收藏',
							icon: 'success'
						});
					} else {
						uni.showToast({
							title: res?.msg || '操作失败',
							icon: 'none'
						});
					}
				} catch (error) {
					console.error('收藏操作失败:', error);
					uni.showToast({
						title: '操作失败，请稍后重试',
						icon: 'none'
					});
				} finally {
					uni.hideLoading();
				}
			},

			// 加载帖子详情
			async loadPostDetail() {
				this.loading = true;
				uni.showLoading({
					title: '加载中...'
				});

				try {
					const res = await api.forum.getPostDetail(this.postId);
					console.log('帖子详情数据:', res);
					
					if (res && res.code === 200 && res.data) {
						// 处理帖子数据
						this.post = {
							id: res.data.id,
							title: res.data.title,
							content: res.data.content,
							categoryId: res.data.category_id,
							categoryName: res.data.category_name || '未分类',
							userId: res.data.user_id,
							userName: res.data.user_name || '未知用户',
							userAvatar: res.data.user_avatar || '/static/logo.png',
							viewCount: parseInt(res.data.view_count) || 0,
							likeCount: parseInt(res.data.like_count) || 0,
							replyCount: parseInt(res.data.reply_count) || 0,
							isTop: res.data.is_top === 1,
							isEssence: res.data.is_essence === 1,
							createTime: res.data.create_time,
							updateTime: res.data.update_time,
							isLiked: false, // 默认未点赞
							isFavorited: false, // 默认未收藏
							// 处理帖子图片
							images: res.data.images ? (typeof res.data.images === 'string' ? JSON.parse(res.data.images) : res.data.images) : []
						};
						
						// 判断是否是作者
						this.isAuthor = this.userInfo && this.userInfo.id === this.post.userId;
						
						// 初始化编辑表单
						this.editForm = {
							title: this.post.title,
							content: this.post.content,
							categoryId: this.post.categoryId
						};
						
						// 如果用户已登录，检查点赞状态和收藏状态
						if (this.userInfo) {
							this.checkLikeStatus();
							this.checkFavoriteStatus();
						}
						
						// 加载评论列表
						await this.loadReplies();
						
						// 预加载图片并确定最佳显示模式
						this.preloadImages();
					} else {
						console.error('获取帖子失败:', res?.msg || '未知错误');
						uni.showToast({
							title: res?.msg || '获取帖子失败',
							icon: 'none'
						});
					}
				} catch (error) {
					console.error('获取帖子详情失败:', error);
					uni.showToast({
						title: '网络请求失败',
						icon: 'none'
					});
				} finally {
					this.loading = false;
					uni.hideLoading();
				}
			},

			// 检查点赞状态
			async checkLikeStatus() {
				if (!this.userInfo || !this.postId) return;
				
				try {
					const res = await api.forum.checkLikeStatus(this.postId, this.userInfo.id);
					if (res && res.code === 200 && res.data) {
						this.post.isLiked = res.data.liked === true;
					}
				} catch (error) {
					console.error('检查点赞状态失败:', error);
				}
			},
			
			// 检查收藏状态
			async checkFavoriteStatus() {
				if (!this.userInfo || !this.postId) return;
				
				try {
					const res = await api.favorites.checkFavoriteStatus(this.postId, 2); // 2表示帖子类型
					if (res && res.code === 200) {
						this.post.isFavorited = res.data === true;
					}
				} catch (error) {
					console.error('检查收藏状态失败:', error);
				}
			},

			// 获取头像URL
			getAvatarUrl(avatar) {
				if (avatar && (avatar.startsWith('http://') || avatar.startsWith('https://'))) {
					return avatar;
				}
				if (avatar && avatar.startsWith('/')) {
					const baseApiUrl = 'http://192.168.194.9:8080';
					return baseApiUrl + avatar;
				}
				return '/static/logo.png';
			},

			// 获取图片URL
			getImageUrl(image) {
				if (!image) return '/static/logo.png';
				
				if (image.startsWith('http://') || image.startsWith('https://')) {
					return image;
				}
				
				if (image.startsWith('/')) {
					const baseApiUrl = 'http://192.168.194.9:8080';
					return baseApiUrl + image;
				}
				
				return image;
			},

			// 预览图片
			previewImage(index) {
				if (!this.post.images || !this.post.images.length) return;
				
				const urls = this.post.images.map(img => this.getImageUrl(img));
				uni.previewImage({
					current: index,
					urls: urls,
					indicator: 'number'
				});
			},

			// 格式化时间
			formatTime(timestamp) {
				if (!timestamp) return '未知时间';
				
				// 如果是字符串格式的时间，直接返回
				if (typeof timestamp === 'string') {
					return timestamp;
				}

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
					return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')} ${String(date.getHours()).padStart(2, '0')}:${String(date.getMinutes()).padStart(2, '0')}`;
				}
			},

			// 返回上一页
			goBack() {
				uni.navigateBack();
			},

			// 点赞帖子
			async likePost() {
				if (!this.checkLogin()) return;

				try {
					// 显示加载中
					uni.showLoading({
						title: '处理中...'
					});

					// 调用点赞API
					let res;
					if (!this.post.isLiked) {
						// 点赞操作
						res = await api.forum.likePost(this.postId, this.userInfo.id);
					} else {
						// 取消点赞操作
						res = await api.forum.unlikePost(this.postId, this.userInfo.id);
					}
					
					if (res && res.code === 200) {
						// 更新帖子点赞状态
						this.post.isLiked = !this.post.isLiked;
						if (this.post.isLiked) {
							this.post.likeCount++;
						} else {
							this.post.likeCount--;
						}
						uni.showToast({
							title: this.post.isLiked ? '点赞成功' : '已取消点赞',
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
						title: '网络请求失败',
						icon: 'none'
					});
				} finally {
					uni.hideLoading();
				}
			},

			// 显示评论输入框
			showCommentInput() {
				if (!this.checkLogin()) return;
				this.showInput = true;
				this.replyToId = 0; // 默认回复帖子
				
				// 自动聚焦输入框
				setTimeout(() => {
					const input = document.querySelector('.comment-input input');
					if (input) {
						input.focus();
					}
				}, 100);
			},

			// 检查登录状态
			checkLogin() {
				if (!this.userInfo) {
					uni.showModal({
						title: '提示',
						content: '您尚未登录，是否前往登录页面？',
						success: (res) => {
							if (res.confirm) {
								uni.navigateTo({
									url: '/pages/login/login'
								});
							}
						}
					});
					return false;
				}
				return true;
			},

			// 加载回复列表
			async loadReplies(isLoadMore = false) {
				if (!isLoadMore) {
					this.page = 1;
					this.replies = [];
				}

				if (this.isLoadingMore) return;
				this.isLoadingMore = true;

				try {
					// 显示加载中
					if (!isLoadMore) {
						uni.showLoading({
							title: '加载中...'
						});
					}

					const params = {
						page: this.page,
						pageSize: this.pageSize
					};

					const res = await api.forum.getForumReplies(this.postId, params);
					
					if (res && res.code === 200 && res.data) {
						// 处理回复数据
						const newReplies = res.data.list || [];
						
						// 为每个回复添加点赞状态标记
						for (const reply of newReplies) {
							reply.isLiked = false; // 默认未点赞
						}

						if (isLoadMore) {
							this.replies = [...this.replies, ...newReplies];
						} else {
							this.replies = newReplies;
						}

						// 判断是否还有更多数据
						const total = res.data.pagination?.total || 0;
						this.hasMore = this.replies.length < total;
						
						// 如果用户已登录，检查评论点赞状态
						if (this.userInfo) {
							await this.checkRepliesLikeStatus();
						}
					} else {
						uni.showToast({
							title: res?.msg || '获取评论失败',
							icon: 'none'
						});
					}
				} catch (error) {
					console.error('获取评论列表失败:', error);
				} finally {
					this.isLoadingMore = false;
					uni.hideLoading();
				}
			},

			// 加载更多回复
			loadMoreReplies() {
				if (this.hasMore && !this.isLoadingMore) {
					this.page++;
					this.loadReplies(true);
				}
			},
			
			// 检查所有评论的点赞状态
			async checkRepliesLikeStatus() {
				if (!this.userInfo || !this.replies.length) return;
				
				// 遍历每个评论，检查是否已点赞
				for (const reply of this.replies) {
					try {
						const res = await api.forum.checkReplyLikeStatus(reply.id, this.userInfo.id);
						if (res && res.code === 200 && res.data) {
							reply.isLiked = res.data.liked === true;
						}
					} catch (error) {
						console.error('检查评论点赞状态失败:', error);
					}
				}
			},

			// 点赞回复
			async likeReply(reply) {
				if (!this.checkLogin()) return;

				try {
					// 显示加载中
					uni.showLoading({
						title: '处理中...'
					});

					// 调用API进行点赞或取消点赞操作
					let res;
					if (!reply.isLiked) {
						// 点赞操作
						res = await api.forum.likeForumReply(reply.id, this.userInfo.id);
					} else {
						// 取消点赞操作
						res = await api.forum.unlikeForumReply(reply.id, this.userInfo.id);
					}
					
					if (res && res.code === 200) {
						// 更新回复点赞状态
						reply.isLiked = !reply.isLiked;
						if (reply.isLiked) {
							reply.like_count = (parseInt(reply.like_count) || 0) + 1;
						} else {
							reply.like_count = Math.max(0, (parseInt(reply.like_count) || 0) - 1);
						}
					} else {
						uni.showToast({
							title: res?.msg || '操作失败',
							icon: 'none'
						});
					}
				} catch (error) {
					console.error('点赞评论操作失败:', error);
					uni.showToast({
						title: '操作失败，请稍后重试',
						icon: 'none'
					});
				} finally {
					uni.hideLoading();
				}
			},

			// 回复评论
			replyToComment(reply) {
				if (!this.checkLogin()) return;
				
				this.showInput = true;
				this.replyToId = reply.id; // 记录回复的父评论ID
				this.commentText = `@${reply.user_name || reply.userName} `;
				
				// 自动聚焦输入框
				setTimeout(() => {
					const input = document.querySelector('.comment-input input');
					if (input) {
						input.focus();
					}
				}, 100);
			},

			// 显示删除回复确认弹窗
			showDeleteReplyConfirm(reply) {
				this.selectedReply = reply;
				this.$refs.deleteReplyPopup.open();
			},

			// 关闭删除回复确认弹窗
			closeDeleteReplyPopup() {
				this.$refs.deleteReplyPopup.close();
				this.selectedReply = null;
			},

			// 提交评论
			async submitComment() {
				if (!this.commentText.trim()) return;

				try {
					uni.showLoading({
						title: '发送中...'
					});

					const replyData = {
						postId: this.postId,
						content: this.commentText.trim(),
						userId: this.userInfo.id,
						userName: this.userInfo.nickname || this.userInfo.username,
						userAvatar: this.userInfo.avatar || '/static/logo.png',
						parentId: this.replyToId || 0, // 使用记录的replyToId作为父评论ID
						likeCount: 0,  // 默认点赞数为0
						status: 1      // 默认状态为1，表示正常
					};

					const res = await api.forum.createForumReply(replyData);
					
					if (res && res.code === 200) {
						this.showInput = false;
						this.commentText = '';
						// 重新加载帖子详情以更新评论数
						this.loadPostDetail();
						
						uni.showToast({
							title: '评论成功',
							icon: 'success'
						});
					} else {
						uni.showToast({
							title: res?.msg || '评论失败',
							icon: 'none'
						});
						console.error('评论失败:', res?.msg || '未知错误');
					}
				} catch (error) {
					console.error('发送评论失败:', error);
					uni.showToast({
						title: '评论失败，请稍后重试',
						icon: 'none'
					});
				} finally {
					uni.hideLoading();
				}
			},

			// 删除回复
			async deleteReply() {
				if (!this.selectedReply) return;

				try {
					uni.showLoading({
						title: '删除中...'
					});

					const res = await api.forum.deleteForumReply(this.selectedReply.id);

					if (res && res.code === 200) {
						// 从列表中移除该回复
						this.replies = this.replies.filter(reply => reply.id !== this.selectedReply.id);
						
						// 更新帖子回复数
						if (this.post.replyCount > 0) {
							this.post.replyCount--;
						}
						
						uni.showToast({
							title: '删除成功',
							icon: 'success'
						});
					} else {
						uni.showToast({
							title: res?.msg || '删除失败',
							icon: 'none'
						});
					}
				} catch (error) {
					console.error('删除回复失败:', error);
					uni.showToast({
						title: '删除失败，请稍后重试',
						icon: 'none'
					});
				} finally {
					uni.hideLoading();
					this.closeDeleteReplyPopup();
				}
			},

			// 关闭海报
			closePoster() {
				this.showPoster = false;
			},
			
			// 分享帖子
			sharePost() {
				// 显示分享面板
				this.showSharePanel = true;
			},

			// 关闭分享面板
			closeSharePanel() {
				this.showSharePanel = false;
			},

					// 分享到微信
		shareToWeChat(scene) {
			this.closeSharePanel();
			uni.showToast({
				title: '功能开发中，敬请期待',
				icon: 'none',
				duration: 2000
			});
		},

					// 分享到QQ
		shareToQQ(scene) {
			this.closeSharePanel();
			uni.showToast({
				title: '功能开发中，敬请期待',
				icon: 'none',
				duration: 2000
			});
		},
			
			// 获取分享图片URL
			getShareImageUrl() {
				// 优先使用帖子的图片
				if(this.post.images && this.post.images.length > 0) {
					const image = this.post.images[0];
					// 确保图片URL是完整的
					return this.getImageUrl(image);
				}
				
				// 如果没有图片，使用默认图片
				return '/static/logo.png';
			},

					// 生成海报
		async generatePoster() {
			this.closeSharePanel();
			uni.showToast({
				title: '功能开发中，敬请期待',
				icon: 'none',
				duration: 2000
			});
		},

					// 复制链接
		copyLink() {
			this.closeSharePanel();
			uni.showToast({
				title: '功能开发中，敬请期待',
				icon: 'none',
				duration: 2000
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

			// 轮播图切换事件
			onSwiperChange(e) {
				this.currentSwiperIndex = e.detail.current;
			},

			// 跳转到用户个人主页
			goToUserProfile() {
				if (this.post.userId) {
					uni.navigateTo({
						url: `/pages/user/profile?userId=${this.post.userId}`
					});
				} else {
					uni.showToast({
						title: '用户信息不完整',
						icon: 'none'
					});
				}
			},
			
			// 根据图片类型选择合适的展示模式
			getImageMode(img) {
				// 如果已经缓存了该图片的模式，直接返回
				if (this.imageModesCache && this.imageModesCache[img]) {
					return this.imageModesCache[img];
				}
				
				// 默认使用aspectFill模式
				return 'aspectFill';
			},

			// 在loadPostDetail成功后添加
			// 预加载图片并确定最佳显示模式
			preloadImages() {
				if (!this.post.images || !this.post.images.length) return;
				
				this.post.images.forEach((img, index) => {
					const url = this.getImageUrl(img);
					// 获取图片信息
					uni.getImageInfo({
						src: url,
						success: (res) => {
							// 根据图片宽高比决定显示模式
							const aspectRatio = res.width / res.height;
							
							// 如果是竖图(高>宽)，使用aspectFit模式以完整显示
							if (aspectRatio < 0.8) {
								this.$set(this.imageModesCache, img, 'aspectFit');
							} 
							// 如果是接近正方形或横图，使用aspectFill模式
							else {
								this.$set(this.imageModesCache, img, 'aspectFill');
							}
						},
						fail: () => {
							// 失败时默认使用aspectFill
							this.$set(this.imageModesCache, img, 'aspectFill');
						}
					});
				});
			},
		}
	}
</script>

<style lang="scss">
	.post-detail {
		min-height: 100vh;
		background-color: #f8faff;
		background: linear-gradient(135deg, #f0f5ff 0%, #e6f7ff 100%);
		padding-bottom: 120rpx; // 为底部工具栏留出空间
		position: relative;

		// 顶部导航栏
		.nav-bar {
			position: fixed;
			top: 0;
			left: 0;
			right: 0;
			height: 88rpx;
			background-color: rgba(255, 255, 255, 0.95);
			backdrop-filter: blur(10px);
			display: flex;
			align-items: center;
			justify-content: space-between;
			padding: 0 30rpx;
			z-index: 100;
			box-shadow: 0 2rpx 10rpx rgba(0, 0, 0, 0.05);
			border-bottom: 1rpx solid rgba(30, 136, 229, 0.1);

			.left {
				padding: 20rpx;
				transition: opacity 0.3s ease;
				flex-shrink: 0;

				&:active {
					opacity: 0.7;
				}
			}

							.user-info {
				flex: 1;
				display: flex;
				align-items: center;

				.avatar {
					width: 60rpx;
					height: 60rpx;
					border-radius: 50%;
					margin-right: 16rpx;
					border: 2rpx solid #1E88E5;
					box-shadow: 0 2rpx 8rpx rgba(30, 136, 229, 0.2);
					background-color: #f5f9fc; /* 添加背景色 */
					background-image: url('/static/logo.png'); /* 添加默认背景图片 */
					background-size: cover; /* 确保背景图片覆盖整个区域 */
					background-position: center; /* 居中背景图片 */
				}
				
				.name {
					font-size: 28rpx;
					font-weight: 500;
					color: #333;
					max-width: 200rpx;
					white-space: nowrap;
					overflow: hidden;
					text-overflow: ellipsis;
					flex: 1;
				}

				.profile-btn {
					padding: 16rpx 20rpx;
					display: flex;
					align-items: center;
					justify-content: center;
					background-color: #ffffff;
					border-radius: 12rpx;
					margin-left: auto;
					margin-right: 0;
					transition: all 0.3s ease;
					box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.15);
					border: 1rpx solid #1E88E5;

					text {
						font-size: 22rpx;
						color: #1E88E5;
						font-weight: 500;
						white-space: nowrap;
					}

					&:active {
						box-shadow: 0 2rpx 8rpx rgba(0, 0, 0, 0.2);
						transform: scale(0.95);
					}
				}
			}

			.right {
				width: 60rpx; // 预留空间保持对称
				flex-shrink: 0;
						}
					}
		
		// 内容区域
		.content-area {
			position: absolute;
			top: 0;
			bottom: 110rpx; // 减去底部工具栏高度
			left: 0;
			right: 0;
			width: 100%;
			height: auto;
			background-color: #f8faff;
			background: linear-gradient(135deg, #f0f5ff 0%, #e6f7ff 100%);
			
			// 底部空白区域
			.bottom-space {
				height: 120rpx;
				width: 100%;
				background-color: transparent;
			}
			
			// 轮播图容器
			.swiper-container {
				position: relative;
				width: 100%;
				height: auto;
				min-height: 400rpx;
				max-height: 70vh; // 最大高度限制为视口高度的70%
				margin-bottom: 0;
				background-color: #f5f5f5; // 添加背景色
				
				// 轮播图
				.post-swiper {
					width: 100%;
					height: 500rpx; // 保持固定高度
					
					.swiper-image {
						width: 100%;
						height: 100%;
						display: block;
						margin: 0 auto;
						background-color: #f5f5f5; // 添加背景色
					}
				}

				// 页数指示器样式
				.swiper-indicator {
					position: absolute;
					right: 20rpx;
					top: 20rpx;
					background-color: rgba(0, 0, 0, 0.5);
					color: #ffffff;
					padding: 6rpx 16rpx;
					border-radius: 30rpx;
					font-size: 24rpx;
					z-index: 10;
						}
					}
					
			// 帖子正文部分
			.post-main {
				padding: 30rpx;
				background-color: #ffffff;
				border-radius: 20rpx;
				margin: 0 20rpx;
				box-shadow: 0 4rpx 20rpx rgba(30, 136, 229, 0.1);
				margin-top: 20rpx; // 添加与轮播图的距离
				
				// 分类标签
			.tags {
				display: flex;
				flex-wrap: wrap;
				gap: 12rpx;
					margin-bottom: 16rpx;

				.tag {
						padding: 8rpx 24rpx;
						background-color: rgba(30, 136, 229, 0.1);
					backdrop-filter: blur(5px);
					border-radius: 20rpx;
					font-size: 24rpx;
						color: #1E88E5;
					transition: transform 0.3s ease;
						border: 1rpx solid rgba(30, 136, 229, 0.2);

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

				.title {
					font-size: 36rpx;
					font-weight: 600;
					color: #333;
					line-height: 1.4;
					margin-bottom: 16rpx;
					}

				.time {
						font-size: 24rpx;
					color: #999;
					margin-bottom: 20rpx;
					}

				.content {
					font-size: 28rpx;
					color: #666;
					line-height: 1.8;
					margin-bottom: 30rpx;
					text-align: justify;
					}
				
				// 统计数据
				.stats {
				display: flex;
					border-top: 1rpx solid rgba(30, 136, 229, 0.1);
					padding-top: 20rpx;

					.stat-item {
						flex: 1;
					display: flex;
						flex-direction: column;
					align-items: center;
						
						.value {
							font-size: 32rpx;
							color: #1E88E5;
							font-weight: 600;
							margin-bottom: 4rpx;
					}

						.label {
							font-size: 24rpx;
							color: #999;
					}
				}
			}
		}

			// 评论区
		.comments {
				margin: 30rpx 20rpx;
				background-color: #ffffff;
			border-radius: 20rpx;
				padding: 30rpx;
				box-shadow: 0 4rpx 20rpx rgba(30, 136, 229, 0.1);

			.section-title {
				font-size: 32rpx;
				font-weight: 600;
					color: #333;
				margin-bottom: 30rpx;
					position: relative;
					padding-left: 20rpx;
					
					&::before {
						content: '';
						position: absolute;
						left: 0;
						top: 50%;
						transform: translateY(-50%);
						width: 6rpx;
						height: 30rpx;
						background: #1E88E5;
						border-radius: 3rpx;
					}
			}

			.empty {
				display: flex;
				flex-direction: column;
				align-items: center;
				padding: 60rpx 0;

				image {
					width: 200rpx;
					height: 200rpx;
					margin-bottom: 20rpx;
						opacity: 0.7;
				}

				text {
					font-size: 28rpx;
						color: #999;
				}
			}

				.comment-item {
					padding: 20rpx 0;
					border-bottom: 1rpx solid rgba(30, 136, 229, 0.1);

					&:last-child {
						border-bottom: none;
					}

					.comment-user {
						display: flex;
						align-items: center;
						margin-bottom: 12rpx;

						.avatar {
							width: 64rpx;
							height: 64rpx;
							border-radius: 50%;
							margin-right: 16rpx;
							background-color: #f5f9fc; /* 添加背景色 */
							background-image: url('/static/logo.png'); /* 添加默认背景图片 */
							background-size: cover; /* 确保背景图片覆盖整个区域 */
							background-position: center; /* 居中背景图片 */
						}

						.info {
							flex: 1;
							
							.name {
								font-size: 26rpx;
								font-weight: 500;
								color: #333;
							}

							.time {
								font-size: 22rpx;
								color: #999;
							}
						}

						.delete-btn {
							padding: 10rpx;

							&:active {
								opacity: 0.7;
							}
						}
					}

					.comment-content {
						padding-left: 80rpx;
						font-size: 28rpx;
						color: #333;
						line-height: 1.6;
						margin-bottom: 12rpx;
					}

					.comment-actions {
						display: flex;
						padding-left: 80rpx;
						gap: 20rpx;

						.action {
							display: flex;
							align-items: center;
							gap: 4rpx;

							text {
								font-size: 24rpx;
							}
						}
					}
				}

				.load-more {
					text-align: center;
					padding: 30rpx 0 10rpx;
					
					text {
					font-size: 26rpx;
						color: #1E88E5;
					}
				}
			}
		}
		
		// 底部工具栏
		.tabbar {
			position: fixed;
			bottom: 0;
			left: 0;
			right: 0;
			height: 110rpx; // 增加高度以容纳文本
			background-color: rgba(255, 255, 255, 0.95);
			backdrop-filter: blur(10px);
			border-top: 1rpx solid rgba(30, 136, 229, 0.1);
			display: flex;
			align-items: center;
			padding: 0 20rpx;
			z-index: 100;
			box-shadow: 0 -2rpx 10rpx rgba(0, 0, 0, 0.05);
			
			.comment-box {
				flex: 1;
				height: 70rpx;
				background-color: #f5f5f5;
				border-radius: 35rpx;
				display: flex;
				align-items: center;
				padding: 0 30rpx;
				margin-right: 20rpx;
				
				.placeholder {
					font-size: 28rpx;
					color: #999;
				}
			}
			
			.action-btns {
				display: flex;
				align-items: center;
				
				.action-btn {
					display: flex;
					flex-direction: column;
					align-items: center;
					padding: 0 20rpx;
					
					text {
						font-size: 22rpx;
						margin-top: 4rpx;
					}
					
					.action-text {
						font-size: 20rpx;
						color: #666;
						margin-top: 4rpx;
					}
				}
			}
		}

		// 评论输入框
		.comment-input {
			position: fixed;
			bottom: 0;
			left: 0;
			right: 0;
			background-color: #fff;
			padding: 20rpx 30rpx;
			display: flex;
			align-items: center;
			box-shadow: 0 -2rpx 10rpx rgba(0, 0, 0, 0.05);
			z-index: 101;
			border-top: 1rpx solid rgba(30, 136, 229, 0.1);

			input {
				flex: 1;
				height: 72rpx;
				background-color: #f5f5f5;
				border-radius: 36rpx;
				padding: 0 20rpx;
				font-size: 28rpx;
				margin-right: 20rpx;
			}

			.send-btn {
				width: 120rpx;
				height: 72rpx;
				background: #1E88E5;
				border-radius: 36rpx;
				color: #fff;
				font-size: 28rpx;
				display: flex;
				align-items: center;
				justify-content: center;
				border: none;
				padding: 0;

				&[disabled] {
					background: #cccccc;
			}
		}
	}

		// 分享面板 - 使用guide/detail.vue的样式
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
					color: #333;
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
					background: none;
					border: none;
					transition: all 0.2s ease;
					
					&:active {
						transform: scale(0.95);
					}
					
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
						margin-top: 4rpx;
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
				transition: background-color 0.2s ease;
				
				&:active {
					background-color: #f5f5f5;
				}
			}
		}
	}

	/* 海报弹窗 */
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
	}

	.poster-content {
		width: 80%;
		max-height: 90vh;
		position: relative;
		display: flex;
		flex-direction: column;
		align-items: center;
		background-color: transparent;
		padding: 0;
	}

	.close-poster {
		position: absolute;
		right: -50rpx;
		top: -50rpx;
		padding: 15rpx;
		background: none;
		width: auto;
		height: auto;
	}

	.close-poster .close-icon {
		font-size: 32rpx;
		color: #fff;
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
	}

	.save-btn {
		width: 100%;
		height: 70rpx;
			background: linear-gradient(135deg, #1E88E5, #3498DB);
		color: #fff;
		border-radius: 35rpx;
		font-size: 26rpx;
		display: flex;
		align-items: center;
		justify-content: center;
			box-shadow: 0 4rpx 16rpx rgba(30, 136, 229, 0.4);
		border: none;
	}

	@keyframes slide-up {
		0% { transform: translateY(100%); }
		100% { transform: translateY(0); }
		}
	}
</style> 