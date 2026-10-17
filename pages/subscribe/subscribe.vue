<template>
	<view class="subscribe">
		<!-- 背景图 -->
		<view class="backdrop">
			<view class="backdrop-overlay"></view>
		</view>
		
		<!-- 顶部固定分类标签栏 -->
		<view class="fixed-categories" :class="{ 'show': showFixedCategories }" :style="{ paddingTop: statusBarHeight + 'px' }">
			<view class="fixed-categories-inner">
				<view v-for="(category, index) in categories" :key="index"
					:class="['category', activeCategory.id === category.id ? 'active' : '']"
					@tap="changeCategory(category)">
					<text class="category-name">{{ category.name }}</text>
					<image v-if="category.name === '景点攻略'" src="/static/post/culture.png" mode="aspectFit" class="category-icon"></image>
					<image v-else-if="category.name === '文物鉴赏'" src="/static/post/jingdian.png" mode="aspectFit" class="category-icon"></image>
					<image v-else-if="category.name === '旅行分享'" src="/static/post/journey.png" mode="aspectFit" class="category-icon"></image>
					<image v-else-if="category.name === 'AR体验'" src="/static/post/AR.png" mode="aspectFit" class="category-icon"></image>
				</view>
			</view>
		</view>

		<!-- 用户信息 -->
		<view class="user">
			<view class="avatar-container" @tap="goToMyProfile">
				<view class="avatar">
					<image :src="userInfo && userInfo.avatar ? getAvatarUrl(userInfo.avatar) : '/static/logo.png'"
						mode="aspectFill"
						@error="e => e.target.src = '/static/logo.png'">
					</image>
				</view>
				<view class="avatar-border"></view>
			</view>
			<view class="content" @tap="goToMyProfile">
				<view class="name">{{ userInfo ? userInfo.nickname || userInfo.username : '游客' }}</view>
				<view class="login-tip" v-if="!userInfo" @tap.stop="goToLogin">
					<text>点击登录账号</text>
					<uni-icons type="right" size="14" color="#1E88E5"></uni-icons>
				</view>
				<view class="vip" v-if="userInfo">
					<view class="badge level">
						<image src="/static/forum/Grade/LV13.png" mode="aspectFit"></image>
					</view>
					<view class="badge member">
						<image src="/static/forum/vip_bright.png" mode="aspectFit"></image>
					</view>
				</view>
			</view>
			<button class="button" @tap="createPost">
				<text>发帖</text>
				<uni-icons type="plus" size="16" color="#FFFFFF"></uni-icons>
			</button>
		</view>
		
		<!-- 用户功能入口 -->
		<view class="user-features" v-if="userInfo">
			<view class="feature-item" @tap="goToMyPosts">
				<view class="feature-icon">
					<uni-icons type="chatboxes" size="28" color="#1E88E5"></uni-icons>
				</view>
				<text>我的帖子</text>
				<view class="feature-arrow">
					<uni-icons type="right" size="14" color="#1E88E5"></uni-icons>
				</view>
			</view>
		</view>

		<!-- 论坛信息 -->
		<view class="forum" ref="forumSection">
			<!-- 分类标签 -->
			<view class="categories" ref="categoriesRef">
				<view v-for="(category, index) in categories" :key="index"
					:class="['category', activeCategory.id === category.id ? 'active' : '']"
					@tap="changeCategory(category)">
					<text class="category-name">{{ category.name }}</text>
					<image v-if="category.name === '景点攻略'" src="/static/post/culture.png" mode="aspectFit" class="category-icon"></image>
					<image v-else-if="category.name === '文物鉴赏'" src="/static/post/jingdian.png" mode="aspectFit" class="category-icon"></image>
					<image v-else-if="category.name === '旅行分享'" src="/static/post/journey.png" mode="aspectFit" class="category-icon"></image>
					<image v-else-if="category.name === 'AR体验'" src="/static/post/AR.png" mode="aspectFit" class="category-icon"></image>
				</view>
			</view>

			<!-- 视图切换按钮 -->
			<view class="view-toggle">
				<view class="toggle-btn" :class="{ active: viewMode === 'list' }" @tap="switchViewMode('list')">
					<uni-icons type="list" size="20" :color="viewMode === 'list' ? '#FFFFFF' : '#666'"></uni-icons>
					<text>列表</text>
				</view>
				<view class="toggle-btn" :class="{ active: viewMode === 'grid' }" @tap="switchViewMode('grid')">
					<image src="/static/post/wangge.png" mode="aspectFit" :class="{ 'icon-active': viewMode === 'grid' }"></image>
					<text>网格</text>
				</view>
			</view>

			<!-- 帖子列表 -->
			<view class="posts" :class="viewMode" :style="postList.length === 0 && !isLoading ? 'min-height: 400rpx;' : ''">
				<view class="post-item" v-for="(item, index) in postList" :key="index">
					<!-- 可点击区域 -->
					<view class="post-content" @tap="goToDetail(item)">
						<!-- 网格模式的内容结构调整 -->
						<template v-if="viewMode === 'grid'">
							<!-- 图片区域，只有在有图片时才显示 -->
							<view class="post-cover" v-if="item.images && item.images.length">
								<image 
									:src="item.images[0]"
									mode="aspectFill">
								</image>
							</view>
							<!-- 标题区域 -->
							<view class="post-title" :class="{'no-image': !item.images || item.images.length === 0}">
								{{ (item.title || '晋祠游览攻略').length > 20 ? (item.title || '晋祠游览攻略').substring(0, 20) + '...' : (item.title || '晋祠游览攻略') }}
							</view>
							<!-- 没有图片时显示内容摘要 -->
							<view class="post-summary" v-if="!item.images || item.images.length === 0">
								{{ (item.content || '晋祠是中国现存最早的皇家园林，始建于北魏').length > 50 ? (item.content || '晋祠是中国现存最早的皇家园林，始建于北魏').substring(0, 50) + '...' : (item.content || '晋祠是中国现存最早的皇家园林，始建于北魏') }}
							</view>
							<!-- 底部信息区域 -->
							<view class="post-info-bar">
								<view class="user-info">
									<image class="user-avatar" 
										:src="item.avatar ? getAvatarUrl(item.avatar) : '/static/logo.png'"
										mode="aspectFill"
										@error="e => e.target.src = '/static/logo.png'"
										@tap.stop="goToUserProfile(item)">
									</image>
									<text class="username">{{ (item.nickname && item.nickname.trim()) ? item.nickname : (item.username || '文化爱好者') }}</text>
								</view>
								<view class="view-count">
									<uni-icons type="eye" size="14" color="#999"></uni-icons>
									<text>{{ item.viewCount || 0 }}</text>
								</view>
							</view>
						</template>
						
						<!-- 列表模式保持原有结构 -->
						<template v-else>
						<view class="post-header">
													<view class="post-user">
							<image class="post-avatar"
								:src="item.avatar ? getAvatarUrl(item.avatar) : '/static/logo.png'"
								mode="aspectFill"
								@error="e => e.target.src = '/static/logo.png'"
								@tap.stop="goToUserProfile(item)">
							</image>
								<view class="post-info">
									<view class="post-username">{{ (item.nickname && item.nickname.trim()) ? item.nickname : (item.username || '文化爱好者') }}</view>
									<view class="post-time">{{ item.time || '2小时前' }}</view>
								</view>
							</view>
							<view class="post-tags">
								<view class="post-tag" v-if="item.isTop">置顶</view>
								<view class="post-tag essence" v-if="item.isEssence">精华</view>
								<view class="post-tag category">{{ item.category || '景点攻略' }}</view>
							</view>
						</view>

							<view class="post-content-inner">
							<view class="post-title">{{ item.title || '晋祠游览攻略，千年古建筑的魅力所在' }}</view>
							<view class="post-text">
								{{ item.content || '晋祠是中国现存最早的皇家园林，始建于北魏，距今已有1400多年历史。这里有着众多国宝级文物和建筑，如难老泉、侍女像、圣母像等，值得细细品味...' }}
							</view>
						</view>

						<view class="post-images" v-if="item.images && item.images.length" 
						    :class="{'post-images-one': item.images.length === 1, 'post-images-two': item.images.length === 2, 'post-images-three': item.images.length >= 3}">
							<image v-for="(img, imgIndex) in item.images.slice(0, 3)" :key="imgIndex" 
							    :src="img" 
							    mode="aspectFill"
							    @error="e => e.target.src = '/static/logo.png'"></image>
					</view>

							<!-- 列表模式的底部操作栏 -->
					<view class="post-footer">
						<view class="action" @tap.stop="likePost(item)">
							<uni-icons :type="item.isLiked ? 'heart-filled' : 'heart'" size="18"
										:color="item.isLiked ? '#1E88E5' : '#666'"></uni-icons>
									<text :style="{ color: item.isLiked ? '#1E88E5' : '#666' }">{{ item.likes || 0 }}</text>
						</view>
						<view class="action" @tap.stop="commentPost(item)">
							<uni-icons type="chat" size="18" color="#666"></uni-icons>
							<text>{{ item.comments || 0 }}</text>
						</view>
						<view class="action" @tap.stop="favoritePost(item)">
							<uni-icons :type="item.isFavorited ? 'star-filled' : 'star'" size="18"
										:color="item.isFavorited ? '#1E88E5' : '#666'"></uni-icons>
									<text :style="{ color: item.isFavorited ? '#1E88E5' : '#666' }">收藏</text>
						</view>
						<view class="action" @tap.stop="sharePost(item)">
							<uni-icons type="forward" size="18" color="#666"></uni-icons>
							<text>分享</text>
						</view>
					</view>
						</template>
				</view>
			</view>

				<!-- 无数据提示 -->
				<view class="empty-data" v-if="postList.length === 0 && !isLoading">
					<image src="/static/empty.png" mode="aspectFit" class="empty-icon"></image>
					<text class="empty-text">暂无{{ activeCategory.name === '全部' ? '帖子' : activeCategory.name + '相关的帖子' }}</text>
					<text class="empty-tips">快来发布第一篇帖子吧</text>
				</view>
			</view>
		</view>
		
		<!-- 添加分享面板 -->
		<view class="share-panel" v-if="showSharePanel" @tap.stop="closeSharePanel">
			<view class="share-content" @tap.stop>
				<view class="share-header">
					<text class="share-title">分享到</text>
					<view class="close-btn" @tap="closeSharePanel">
						<text class="close-icon">×</text>
					</view>
				</view>
				
				<view class="share-options">
					<view class="share-item" @tap="shareToWeChat('friend')">
						<view class="share-icon wechat">
							<image src="/static/icons/wechat.png" mode="aspectFit"></image>
						</view>
						<text>微信好友</text>
					</view>
					<view class="share-item" @tap="shareToWeChat('timeline')">
						<view class="share-icon moments">
							<image src="/static/icons/moments.png" mode="aspectFit"></image>
						</view>
						<text>朋友圈</text>
					</view>
					<view class="share-item" @tap="shareToQQ('friend')">
						<view class="share-icon qq">
							<image src="/static/icons/qq.png" mode="aspectFit"></image>
						</view>
						<text>QQ好友</text>
					</view>
					<view class="share-item" @tap="shareToQQ('zone')">
						<view class="share-icon qzone">
							<image src="/static/icons/qzone.png" mode="aspectFit"></image>
						</view>
						<text>QQ空间</text>
					</view>
					<view class="share-item" @tap="generatePoster">
						<view class="share-icon poster">
							<image src="/static/icons/poster.png" mode="aspectFit"></image>
						</view>
						<text>生成海报</text>
					</view>
					<view class="share-item" @tap="copyLink">
						<view class="share-icon link">
							<image src="/static/icons/link.png" mode="aspectFit"></image>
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
				categories: [],
				activeCategory: '',
				postList: [],
				isLoading: false,
				page: 1,
				pageSize: 5,
				userInfo: null, // 添加用户信息
				hasMore: true,
				showSharePanel: false, // 控制分享面板显示
				showPoster: false, // 控制海报显示
				posterUrl: '', // 海报URL
				currentPost: null, // 当前操作的帖子
				viewMode: 'grid', // 新增视图模式，默认为网格模式
				showFixedCategories: false, // 控制顶部固定分类标签栏显示
				categoriesThreshold: 400, // 固定值作为滚动阈值
				statusBarHeight: 20 // 默认状态栏高度
			};
		},
		onLoad() {
			// 获取用户信息
			this.getUserInfo();
			// 调试本地存储
			this.debugLocalStorage();
			// 获取论坛分类
			this.loadCategories();
			// 获取帖子数据
			this.loadPosts();
			// 获取状态栏高度
			this.getStatusBarHeight();
		},
		onPageScroll(e) {
			// 直接使用onPageScroll生命周期，不再使用uni.onPageScroll
			// 获取当前滚动位置
			const scrollTop = e.scrollTop;
			
			// 如果滚动位置超过阈值，显示固定分类标签栏
			if (scrollTop >= this.categoriesThreshold) {
				if (!this.showFixedCategories) {
					this.showFixedCategories = true;
				}
			} else {
				if (this.showFixedCategories) {
					this.showFixedCategories = false;
				}
			}
		},
		// 页面显示时刷新用户信息
		onShow() {
			// 重新获取用户信息，以防用户在其他页面登录或修改了信息
			this.getUserInfo();
			this.debugLocalStorage();

			// 检查是否从登录页返回
			const pages = getCurrentPages();
			const currentPage = pages[pages.length - 1];
			if (currentPage && currentPage.route.includes('subscribe')) {
				// 延迟一下再次获取用户信息，确保登录后的数据已经保存到本地存储
				setTimeout(() => {
					this.getUserInfo();
					this.debugLocalStorage();
				}, 500);
			}
		},
		onReady() {
			// 页面加载完成后，初始化分类标签的位置
			this.initCategoriesPosition();
		},
		onUnload() {
			// 页面卸载时，移除页面滚动监听
			uni.offPageScroll(this.handlePageScroll);
		},
		methods: {
			// 初始化分类标签的位置
			initCategoriesPosition() {
				const query = uni.createSelectorQuery().in(this);
				query.select('.categories').boundingClientRect(data => {
					if (data) {
						// 保存分类标签的顶部位置作为滚动阈值
						this.categoriesThreshold = data.top;
					}
				}).exec();
			},
			
			// 处理页面滚动事件
			handlePageScroll(e) {
				// 获取当前滚动位置
				const scrollTop = e.scrollTop;
				
				// 如果滚动位置超过阈值，显示固定分类标签栏
				if (scrollTop >= this.categoriesThreshold && this.categoriesThreshold > 0) {
					if (!this.showFixedCategories) {
						this.showFixedCategories = true;
					}
				} else {
					if (this.showFixedCategories) {
						this.showFixedCategories = false;
					}
				}
			},
			
			// 获取论坛分类
			async loadCategories() {
				try {
					const res = await api.forum.getForumCategories();
					if (res && res.code === 200 && res.data) {
						// 检查API返回的数据中是否已有"全部"选项
						const hasAllCategory = res.data.some(item => item.id === 0 || item.name === '全部');
						
						if (hasAllCategory) {
							// 如果已有"全部"选项，直接使用API返回的数据
							this.categories = res.data;
						} else {
							// 如果没有"全部"选项，添加一个
							this.categories = [{
								id: 0,
								name: '全部'
							}, ...res.data];
						}

						// 找到"全部"分类并设置为默认选择
						const allCategory = this.categories.find(item => item.id === 0 || item.name === '全部');
						if (allCategory) {
							this.activeCategory = allCategory;
						} else {
							this.activeCategory = this.categories[0];
						}
					} else {
						// 加载失败时使用默认分类
						this.categories = [{
								id: 0,
								name: '全部'
							},
							{
								id: 1,
								name: '景点攻略'
							},
							{
								id: 2,
								name: '文物鉴赏'
							},
							{
								id: 3,
								name: '旅行分享'
							},
							{
								id: 4,
								name: 'AR体验'
							}
						];
						this.activeCategory = this.categories[0];
					}
				} catch (error) {
					console.error('获取论坛分类失败:', error);
					// 加载失败时使用默认分类
					this.categories = [{
							id: 0,
							name: '全部'
						},
						{
							id: 1,
							name: '景点攻略'
						},
						{
							id: 2,
							name: '文物鉴赏'
						},
						{
							id: 3,
							name: '旅行分享'
						},
						{
							id: 4,
							name: 'AR体验'
						}
					];
					this.activeCategory = this.categories[0];
				}
			},

			// 获取用户信息
			async getUserInfo() {
				try {
					const userInfoStr = uni.getStorageSync('userInfo');
					const token = uni.getStorageSync('token');

					// console.log('当前存储的用户信息:', userInfoStr);
					// console.log('当前存储的token:', token);

					if (!token || !userInfoStr) {
						// console.log('token或用户信息不存在');
						this.userInfo = null;
						return;
					}

					try {
						// 尝试解析存储的用户信息
						const userInfo = JSON.parse(userInfoStr);
						// console.log('解析后的用户信息:', userInfo);

						// 检查是否包含必要的基本信息
						if (userInfo && (userInfo.username || userInfo.nickname)) {
							this.userInfo = userInfo;
							// console.log('设置用户信息成功:', this.userInfo);
						} else {
							// console.log('用户信息不包含必要的基本信息');
							uni.removeStorageSync('userInfo');
							this.userInfo = null;
						}
					} catch (parseError) {
						// console.error('解析用户信息失败:', parseError);
						uni.removeStorageSync('userInfo');
						this.userInfo = null;
					}

				} catch (e) {
					// console.error('获取用户信息失败:', e);
					uni.showToast({
						title: '获取用户信息失败',
						icon: 'none'
					});
				}
			},

			// 获取头像URL
			getAvatarUrl(avatar) {
				// 如果头像为空，直接返回默认头像
				if (!avatar) {
					return '/static/logo.png';
				}

				// 如果是完整的URL，直接返回
				if (avatar.startsWith('http://') || avatar.startsWith('https://')) {
					return avatar;
				}

				// 如果是相对路径，拼接基础URL
				if (avatar.startsWith('/')) {
					try {
						// 使用固定的API基础URL
						const baseApiUrl = 'https://api.zwolno.icu';
						return baseApiUrl + avatar;
					} catch (error) {
						console.error('获取API基础URL失败:', error);
					}
				}

				// 其他所有情况返回默认头像
				return '/static/logo.png';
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

			// 创建帖子前检查登录状态
			createPost() {
				if (this.checkLogin()) {
					// 跳转到发帖页面
					uni.navigateTo({
						url: '/pages/post/create'
					});
				}
			},

			// 点赞前检查登录状态
			async likePost(post) {
				if (!this.checkLogin()) return;

				try {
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
				}
			},

			// 评论前检查登录状态
			commentPost(post) {
				if (!this.checkLogin()) return;

				// 实现评论帖子逻辑
				uni.navigateTo({
					url: `/pages/post/detail?id=${post.id}&tab=comment`
				});
				// console.log('评论帖子:', post.id);
			},

			// 收藏前检查登录状态
			async favoritePost(post) {
				if (!this.checkLogin()) return;

				try {
					// 调用真实的API进行收藏操作
					let res;
					if (!post.isFavorited) {
						// 添加收藏
						res = await api.favorites.addFavorite(post.id, 2); // 2表示论坛帖子类型
					} else {
						// 取消收藏
						res = await api.favorites.deleteFavorite(post.id, 2); // 2表示论坛帖子类型
					}
					
					if (res && res.code === 200) {
						// 更新收藏状态
						post.isFavorited = !post.isFavorited;
						
						uni.showToast({
							title: post.isFavorited ? '收藏成功' : '取消收藏',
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
				}
			},

			// 分享前检查登录状态
			sharePost(post) {
				// 设置当前操作的帖子
				this.currentPost = post;
				// 显示分享面板
				this.showSharePanel = true;
			},

			// 关闭分享面板
			closeSharePanel() {
				this.showSharePanel = false;
			},

			// 分享到微信
			shareToWeChat(scene) {
				if(!this.currentPost) return;
				
				// 构建分享参数
				const shareParams = {
					provider: 'weixin',
					scene: scene === 'timeline' ? 'WXSenceTimeline' : 'WXSceneSession',
					type: 0,
					title: this.currentPost.title || '晋韵古建分享',
					summary: this.currentPost.content ? (this.currentPost.content.substring(0, 50) + '...') : '查看精彩内容',
					imageUrl: this.getShareImageUrl(),
					href: `https://api.zwolno.icu/api/share.php?id=${this.currentPost.id}&type=forum`,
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

			// 分享到QQ
			shareToQQ(scene) {
				if(!this.currentPost) return;
				
				// 构建分享参数
				const shareParams = {
					provider: 'qq',
					scene: scene === 'zone' ? 'QQSenceQZone' : 'QQSceneSession',
					type: 0,
					title: this.currentPost.title || '晋韵古建分享',
					summary: this.currentPost.content ? (this.currentPost.content.substring(0, 50) + '...') : '查看精彩内容',
					imageUrl: this.getShareImageUrl(),
					href: `https://api.zwolno.icu/api/share.php?id=${this.currentPost.id}&type=forum`,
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
			
			// 获取分享图片URL
			getShareImageUrl() {
				if(!this.currentPost) return '/static/logo.png';
				
				// 优先使用帖子的图片
				if(this.currentPost.images && this.currentPost.images.length > 0) {
					const image = this.currentPost.images[0];
					// 确保图片URL是完整的
					if (image && !image.startsWith('http')) {
						const baseUrl = 'https://api.zwolno.icu';
						return baseUrl + (image.startsWith('/') ? '' : '/') + image;
					}
					return image;
				}
				
				// 如果没有图片，使用默认图片
				return '/static/logo.png';
			},

			// 生成海报
			async generatePoster() {
				if(!this.currentPost) return;
				
				uni.showLoading({
					title: '正在生成海报...'
				});
				
				try {
					// 这里应该调用后端API生成海报
					// 为简化演示，这里直接使用帖子图片作为海报图片
					await new Promise(resolve => setTimeout(resolve, 1000)); // 模拟生成海报的延迟
					
					this.posterUrl = this.getShareImageUrl();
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
				if(!this.currentPost) return;
				
				const shareLink = `https://api.zwolno.icu/api/share.php?id=${this.currentPost.id}&type=forum`;
				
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

			loadPosts() {
				// 准备请求参数
				const params = {
					page: this.page,
					pageSize: this.pageSize
				};
				
				// 只有当分类不是"全部"时，才传递categoryId参数
				if (this.activeCategory && this.activeCategory.id !== 0 && this.activeCategory.name !== '全部') {
					params.categoryId = this.activeCategory.id;
				}

				// 调用API获取帖子数据
				api.forum.getForumPosts(params)
					.then(res => {
						if (res && res.code === 200 && res.data && res.data.list) {
							const posts = res.data.list.map(post => ({
								id: post.id,
								title: post.title,
								content: post.content,
								// 处理图片 - 如果images字段是JSON字符串，则解析
								images: post.images ? 
									(typeof post.images === 'string' ? JSON.parse(post.images) : post.images) : 
									(post.cover_image ? [post.cover_image] : []),
								// 保持原始字段，在显示时决定优先级
								username: post.user_name || '文化爱好者',
								nickname: post.user_nickname || '',
								user_id: post.user_id || post.author_id, // 确保有用户ID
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

							// 首次加载或切换分类时替换数据，加载更多时追加数据
							if (this.page === 1) {
								this.postList = posts;
							} else {
								this.postList = [...this.postList, ...posts];
							}

							// 判断是否还有更多数据
							const total = res.data.total || 0;
							this.hasMore = this.postList.length < total;
							
							// 检查用户的点赞状态
							this.checkPostsLikeStatus();
							this.checkPostsFavoriteStatus();
						} else {
							uni.showToast({
								title: res?.msg || '获取帖子失败',
								icon: 'none'
							});
						}
					})
					.catch(err => {
						// console.error('获取帖子列表失败:', err);
						uni.showToast({
							title: '网络请求失败',
							icon: 'none'
						});
					})
					.finally(() => {
						uni.stopPullDownRefresh();
					});
			},

			// 检查用户对每个帖子的点赞状态
			async checkPostsLikeStatus() {
				// 如果用户未登录，则不检查点赞状态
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
						console.error('获取点赞状态失败:', error);
					}
				}
			},

			// 检查用户对每个帖子的收藏状态
			async checkPostsFavoriteStatus() {
				// 如果用户未登录，则不检查收藏状态
				if (!this.userInfo) return;
				
				// 对每个帖子检查收藏状态
				for (const post of this.postList) {
					try {
						const res = await api.favorites.checkFavoriteStatus(post.id, 2); // 2表示帖子类型
						if (res && res.code === 200) {
							post.isFavorited = res.data === true;
						}
					} catch (error) {
						// 忽略错误，默认为未收藏
						console.error('获取收藏状态失败:', error);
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

			changeCategory(category) {
				if (this.activeCategory === category) return;

				this.activeCategory = category;
				this.page = 1; // 重置页码
				// 根据分类重新加载帖子
				this.loadPosts();
			},
			loadMorePosts() {
				if (this.isLoading || !this.hasMore) return;

				this.page++;
				this.loadPosts();
			},
			// 调试本地存储
			debugLocalStorage() {
				const token = uni.getStorageSync('token');
				const userInfoStr = uni.getStorageSync('userInfo');

				// console.log('===== 调试本地存储 =====');
				// console.log('token:', token);
				// console.log('userInfoStr:', userInfoStr);

				if (userInfoStr) {
					try {
						const parsedUserInfo = JSON.parse(userInfoStr);
						// console.log('解析后的用户信息:', parsedUserInfo);
					} catch (e) {
						// console.error('解析用户信息失败:', e);
					}
				}
				// console.log('========================');
			},

			// 跳转到登录页面
			goToLogin() {
				// 直接跳转到登录页面，不再显示选择弹窗
				uni.navigateTo({
					url: '/pages/login/login'
				});
			},

			// 快速登录
			quickLogin() {
				// 显示加载中
				uni.showLoading({
					title: '登录中...'
				});

				// 使用默认账号登录
				const loginData = {
					username: 'zhangsan',
					password: '123456'
				};

				// 模拟登录请求
				setTimeout(() => {
					// 隐藏加载中
					uni.hideLoading();

					// 模拟登录响应数据
					const response = {
						code: 200,
						msg: "登录成功",
						data: {
							token: "fdc0a43d65a041458b868dd79a36a6ea",
							userInfo: {
								id: 1,
								username: "zhangsan",
								nickname: "张三",
								avatar: "/static/logo.png"
							}
						}
					};

					// console.log('登录响应数据:', response);

					if (response.code === 200 && response.data) {
						// 保存token
						uni.setStorageSync('token', response.data.token);
						console.log('保存token成功:', response.data.token);

						// 保存用户信息
						const userInfoStr = JSON.stringify(response.data.userInfo);
						uni.setStorageSync('userInfo', userInfoStr);
						console.log('保存用户信息成功:', userInfoStr);

						// 更新当前状态
						this.userInfo = response.data.userInfo;
						console.log('更新组件状态成功:', this.userInfo);

						// 显示登录成功
						uni.showToast({
							title: '登录成功',
							icon: 'success'
						});

						// 刷新页面状态
						this.getUserInfo();
						console.log('刷新后的用户信息:', this.userInfo);
					} else {
						console.error('登录响应异常:', response);
						uni.showToast({
							title: response.msg || '登录失败',
							icon: 'none'
						});
					}
				}, 1000);
			},

			// 跳转到帖子详情页
			goToDetail(post) {
				uni.navigateTo({
					url: `/pages/post/detail?id=${post.id}`
				});
			},

			// 跳转到我的帖子页面
			goToMyPosts() {
				uni.navigateTo({
					url: '/pages/subscribe/myPosts'
				});
			},

			// 跳转到用户主页
			goToUserProfile(post) {
				// 检查是否有用户ID（注意：不要使用post.id，那是帖子ID）
				const userId = post.user_id;
				if (userId) {
					uni.navigateTo({
						url: `/pages/user/profile?userId=${userId}`
					});
				} else {
					console.error('用户ID缺失，帖子数据:', post);
					uni.showToast({
						title: '用户信息不完整',
						icon: 'none'
					});
				}
			},

			// 跳转到自己的主页
			goToMyProfile() {
				// 检查是否已登录
				if (!this.userInfo) {
					// 未登录用户点击头像区域也跳转到登录页面
					this.goToLogin();
					return;
				}

				// 已登录用户跳转到自己的主页
				if (this.userInfo.id) {
					uni.navigateTo({
						url: `/pages/user/profile?userId=${this.userInfo.id}`
					});
				} else {
					uni.showToast({
						title: '用户信息获取失败',
						icon: 'none'
					});
				}
			},

			// 切换视图模式
			switchViewMode(mode) {
				this.viewMode = mode;
			},
			
			// 获取状态栏高度
			getStatusBarHeight() {
				// 获取系统信息
				const systemInfo = uni.getSystemInfoSync();
				// 设置状态栏高度（单位px）
				this.statusBarHeight = systemInfo.statusBarHeight || 20;
			}
		},
		// 下拉刷新
		onPullDownRefresh() {
			this.page = 1;
			this.loadPosts();
			setTimeout(() => {
				uni.stopPullDownRefresh();
			}, 1000);
		},
		// 上拉加载更多
		onReachBottom() {
			this.loadMorePosts();
		}
	}
</script>

<style lang="scss">
	// 修改顶部固定分类标签栏样式
	.fixed-categories {
		position: fixed;
		top: 0;
		left: 0;
		right: 0;
		height: 120rpx; // 增加高度
		background: rgba(255, 255, 255, 0.95);
		backdrop-filter: blur(10px);
		z-index: 1000; // 增加z-index确保显示在最上层
		transform: translateY(-100%);
		transition: transform 0.3s ease-in-out;
		box-shadow: 0 2rpx 10rpx rgba(30, 136, 229, 0.1);
		border-bottom: 1rpx solid rgba(30, 136, 229, 0.1);
		padding: 0 20rpx 15rpx; // 增加底部内边距，提供更多白色背景空间
		display: flex;
		align-items: flex-end; // 将内容调整为底部对齐
		
		&.show {
			transform: translateY(0);
		}
		
		.fixed-categories-inner {
			display: flex;
			overflow-x: auto;
			width: 100%;
			-webkit-overflow-scrolling: touch;
			padding-bottom: 5rpx; // 增加内部元素底部空间
			
			&::-webkit-scrollbar {
				display: none;
			}
			
			.category {
				padding: 10rpx 30rpx 15rpx; // 增加底部内边距
				background-color: #FFFFFF;
				border-radius: 30rpx;
				margin-right: 20rpx;
				margin-bottom: 10rpx; // 添加底部外边距
				font-size: 26rpx;
				color: #666666;
				white-space: nowrap;
				transition: all 0.3s ease;
				box-shadow: 0 2rpx 8rpx rgba(0, 0, 0, 0.05);
				font-family: "微软雅黑", "Microsoft YaHei", sans-serif;
				position: relative;
				overflow: hidden;
				display: flex;
				flex-direction: column;
				align-items: center;
				justify-content: center;
				height: auto;
				min-width: 100rpx;
				flex-shrink: 0;

				.category-name {
					margin-bottom: 8rpx;
					text-align: center;
				}
				
				.category-icon {
					width: 40rpx;
					height: 40rpx;
					margin-top: 4rpx;
					opacity: 0.7;
					transition: all 0.3s ease;
				}

				&.active {
					background: linear-gradient(135deg, #1E88E5, #3498DB);
					color: #fff;
					font-weight: 500;
					box-shadow: 0 4rpx 12rpx rgba(30, 136, 229, 0.2);
					
					.category-icon {
						opacity: 1;
						filter: brightness(0) invert(1);
					}
				}

				&:active {
					transform: scale(0.95);
				}
			}
		}
	}

	.subscribe {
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

			&:active {
				transform: translateY(2rpx);
			}

			.avatar-container {
				position: relative;
				width: 130rpx;
				height: 130rpx;
				cursor: pointer;
				transition: all 0.3s ease;

				&:active {
					transform: scale(0.95);
				}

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
					background-color: #f5f9fc; /* 添加背景色 */
					background-image: url('/static/logo.png'); /* 添加默认背景图片 */
					background-size: cover; /* 确保背景图片覆盖整个区域 */
					background-position: center; /* 居中背景图片 */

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
				cursor: pointer;
				transition: all 0.3s ease;

				&:active {
					transform: translateX(2rpx);
					opacity: 0.8;
				}

				.name {
					font-size: 36rpx;
					font-weight: 600;
					color: #333333;
					margin-bottom: 12rpx;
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

				.login-tip {
					display: flex;
					align-items: center;
					font-size: 26rpx;
					color: #1E88E5;
					margin-top: 8rpx;
					transition: all 0.3s ease;
					position: relative;
					padding: 4rpx 0;

					text {
						margin-right: 4rpx;
					}

					&:active {
						opacity: 0.7;
						transform: translateX(4rpx);
					}

					&::before {
						content: '';
						position: absolute;
						left: 0;
						top: 50%;
						width: 4rpx;
						height: 24rpx;
						background: #1E88E5;
						transform: translateY(-50%);
						border-radius: 2rpx;
					}
				}

				.vip {
					display: flex;
					align-items: center;
					height: 50rpx;
					margin-top: 8rpx;

					.badge {
						display: flex;
						align-items: center;
						justify-content: center;
						margin-right: 16rpx;
						border-radius: 8rpx;
						overflow: hidden;
						transition: all 0.3s ease;
						position: relative;

						&:active {
							transform: scale(0.95);
						}

						&.level {
							background: linear-gradient(135deg, #FFA000, #FFB300);
							padding: 2rpx 4rpx;
							box-shadow: 0 2rpx 8rpx rgba(255, 160, 0, 0.3);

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

							image {
								width: 60rpx;
								height: 34rpx;
							}
						}

						&.member {
							background: linear-gradient(135deg, #FFA000, #FFB300);
							padding: 2rpx 4rpx;
							box-shadow: 0 2rpx 8rpx rgba(255, 160, 0, 0.3);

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

							image {
								width: 60rpx;
								height: 34rpx;
							}
						}
					}
				}
			}

			.button {
				min-width: 160rpx;
				height: 70rpx;
				display: flex;
				align-items: center;
				justify-content: center;
				border-radius: 35rpx;
				background: linear-gradient(135deg, #1E88E5, #3498DB);
				color: #FFFFFF;
				font-size: 28rpx;
				font-weight: 500;
				box-shadow: 0 4rpx 12rpx rgba(30, 136, 229, 0.3);
				padding: 0 24rpx;
				transition: all 0.3s ease;
				border: none;
				font-family: "微软雅黑", "Microsoft YaHei", sans-serif;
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

				text {
					margin-right: 8rpx;
				}

				&:active {
					transform: scale(0.95);
					box-shadow: 0 2rpx 8rpx rgba(30, 136, 229, 0.2);
				}
			}
		}

		.categories {
			display: flex;
			overflow-x: auto;
			padding: 10rpx 0;
			margin-bottom: 20rpx;
			-webkit-overflow-scrolling: touch;
			position: relative;

			&::-webkit-scrollbar {
				display: none;
			}

			.category {
				padding: 12rpx 30rpx;
				background-color: #FFFFFF;
				border-radius: 30rpx;
				margin-right: 20rpx;
				font-size: 26rpx;
				color: #666666;
				white-space: nowrap;
				transition: all 0.3s ease;
				box-shadow: 0 2rpx 8rpx rgba(0, 0, 0, 0.05);
				font-family: "微软雅黑", "Microsoft YaHei", sans-serif;
				position: relative;
				overflow: hidden;
				display: flex;
				flex-direction: column;
				align-items: center;
				justify-content: center;
				height: auto;
				padding-bottom: 15rpx;
				min-width: 100rpx;

				.category-name {
					margin-bottom: 8rpx;
					text-align: center;
				}
				
				.category-icon {
					width: 40rpx;
					height: 40rpx;
					margin-top: 4rpx;
					opacity: 0.7;
				transition: all 0.3s ease;
				}

				&.active {
					background: linear-gradient(135deg, #1E88E5, #3498DB);
					color: #fff;
					font-weight: 500;
					box-shadow: 0 4rpx 12rpx rgba(30, 136, 229, 0.2);
					
					.category-icon {
						opacity: 1;
						filter: brightness(0) invert(1);
					}
				}

				&:active {
					transform: scale(0.95);
				}
			}
		}

		.view-toggle {
			display: flex;
			justify-content: space-between;
			margin-bottom: 30rpx;
			padding: 5rpx;
			background-color: #FFFFFF;
			border-radius: 25rpx;
			backdrop-filter: blur(10px);
			box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05);
			width: 100%;
			box-sizing: border-box;
		}

		.toggle-btn {
			display: flex;
			align-items: center;
			justify-content: center;
			padding: 12rpx 0;
			border-radius: 20rpx;
				transition: all 0.3s ease;
			background-color: #FFFFFF;
			font-size: 24rpx;
			color: #666;
				position: relative;
				overflow: hidden;
			flex: 1;
			margin: 0 5rpx;

			&.active {
				background: linear-gradient(135deg, #1E88E5, #3498DB);
				color: #fff;
				box-shadow: 0 4rpx 12rpx rgba(30, 136, 229, 0.3);
				transform: translateY(-2rpx);
				}

				&:active {
				transform: scale(0.95);
				}

			uni-icons {
				margin-right: 6rpx;
				}

			image {
				width: 20px;
				height: 20px;
				margin-right: 6rpx;
				opacity: 0.7;
				
				&.icon-active {
					opacity: 1;
					filter: brightness(0) invert(1);
				}
			}

			text {
				position: relative;
				z-index: 1;
			}
		}

		.forum {
			margin-top: 40rpx;
			padding: 0;
			position: relative;
			width: 100%;
			box-sizing: border-box;

			&::before {
				content: '';
				position: absolute;
				top: -20rpx;
				left: 50%;
				transform: translateX(-50%);
				width: 200rpx;
				height: 4rpx;
				background: linear-gradient(90deg,
						transparent 0%,
						rgba(139, 69, 19, 0.3) 50%,
						transparent 100%);
			}

			.categories {
				display: flex;
				overflow-x: auto;
				padding: 10rpx 0;
				margin-bottom: 20rpx;
				-webkit-overflow-scrolling: touch;
				position: relative;

				&::-webkit-scrollbar {
					display: none;
				}

				.category {
					padding: 10rpx 30rpx;
					background-color: #FFFFFF;
					border-radius: 30rpx;
					margin-right: 20rpx;
					font-size: 26rpx;
					color: #666666;
					white-space: nowrap;
					transition: all 0.3s ease;
					box-shadow: 0 2rpx 8rpx rgba(0, 0, 0, 0.05);
					font-family: "微软雅黑", "Microsoft YaHei", sans-serif;
					position: relative;
					overflow: hidden;
					display: flex;
					flex-direction: column;
					align-items: center;
					justify-content: center;
					height: auto;
					padding-bottom: 15rpx;
					min-width: 100rpx;
					flex-shrink: 0;

					.category-name {
						margin-bottom: 8rpx;
						text-align: center;
					}
					
					.category-icon {
						width: 40rpx;
						height: 40rpx;
						margin-top: 4rpx;
						opacity: 0.7;
						transition: all 0.3s ease;
					}

					&.active {
						background: linear-gradient(135deg, #1E88E5, #3498DB);
						color: #fff;
						font-weight: 500;
						box-shadow: 0 4rpx 12rpx rgba(30, 136, 229, 0.2);
						
						.category-icon {
							opacity: 1;
							filter: brightness(0) invert(1);
						}
					}

					&:active {
						transform: scale(0.95);
					}
				}
			}

			.view-toggle {
				display: flex;
				justify-content: space-between;
				margin-bottom: 30rpx;
				padding: 5rpx;
				background-color: #FFFFFF;
				border-radius: 25rpx;
				backdrop-filter: blur(10px);
				box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05);
				width: 100%;
				box-sizing: border-box;
			}

			.toggle-btn {
				display: flex;
				align-items: center;
				justify-content: center;
				padding: 12rpx 0;
				border-radius: 20rpx;
				transition: all 0.3s ease;
				background-color: #FFFFFF;
				font-size: 24rpx;
				color: #666;
				position: relative;
				overflow: hidden;
				flex: 1;
				margin: 0 5rpx;

				&.active {
					background: linear-gradient(135deg, #1E88E5, #3498DB);
					color: #fff;
					box-shadow: 0 4rpx 12rpx rgba(30, 136, 229, 0.3);
					transform: translateY(-2rpx);
					}

					&:active {
						transform: scale(0.95);
					}

				uni-icons {
					margin-right: 6rpx;
				}
				
				image {
					width: 20px;
					height: 20px;
					margin-right: 6rpx;
					opacity: 0.7;
					
					&.icon-active {
						opacity: 1;
						filter: brightness(0) invert(1);
					}
				}

				text {
					position: relative;
					z-index: 1;
				}
			}

			.posts {
				// 基础样式
				width: 100%;
				box-sizing: border-box;
				padding: 0 10rpx;
				margin: 0 auto;
				position: relative;
				min-height: 300rpx;

				// 列表模式（默认）
				&.list {
				.post-item {
						background-color: #FFFFFF;
					backdrop-filter: blur(10px);
					border-radius: 20rpx;
					 padding: 25rpx;
					margin-bottom: 30rpx;
						 box-shadow: none; /* 去除阴影 */
					border: none; /* 去除边框 */
					transition: all 0.3s ease;
					animation: slideUp 0.5s ease-out;
					position: relative;
					overflow: hidden;
						width: 100%;
						display: block;
						box-sizing: border-box;

					&::before {
						content: '';
						position: absolute;
						top: 0;
						left: 0;
						right: 0;
						height: 4rpx;
						background: linear-gradient(90deg,
								transparent 0%,
									rgba(30, 136, 229, 0.5) 50%,
								transparent 100%);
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

					&:active {
						transform: translateY(2rpx);
							box-shadow: 0 2rpx 8rpx rgba(30, 136, 229, 0.15);
					}

					.post-header {
						display: flex;
						justify-content: space-between;
						align-items: center;
						margin-bottom: 20rpx;
						position: relative;
							flex-wrap: wrap;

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
								flex: 1;
								min-width: 0;

							.post-avatar {
								width: 80rpx;
								height: 80rpx;
								border-radius: 50%;
								margin-right: 16rpx;
									border: 2rpx solid #1E88E5;
									box-shadow: 0 2rpx 8rpx rgba(30, 136, 229, 0.2);
								position: relative;
								overflow: hidden;
									flex-shrink: 0;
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
									flex: 1;
									min-width: 0;
									overflow: hidden;

								.post-username {
									font-size: 28rpx;
									font-weight: 500;
										color: #1E88E5;
									text-shadow: 0 1px 1px rgba(0, 0, 0, 0.05);
									font-family: "楷体", KaiTi, serif;
									position: relative;
									display: inline-block;
										max-width: 100%;
										white-space: nowrap;
										overflow: hidden;
										text-overflow: ellipsis;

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
										color: #666;
									margin-top: 4rpx;
								}
							}
						}

						.post-tags {
							display: flex;
							align-items: center;
								flex-wrap: wrap;
								margin-top: 8rpx;

							.post-tag {
								padding: 6rpx 16rpx;
									background-color: rgba(30, 136, 229, 0.1);
								border-radius: 20rpx;
								margin-right: 10rpx;
									margin-bottom: 8rpx;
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

					.post-content-inner {
						margin-bottom: 20rpx;

						.post-title {
							font-size: 32rpx;
							font-weight: 600;
								color: #333;
							margin-bottom: 16rpx;
							line-height: 1.4;
							text-shadow: 0 1px 1px rgba(0, 0, 0, 0.05);
							font-family: "楷体", KaiTi, serif;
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
								color: #666;
							line-height: 1.8;
							display: -webkit-box;
							-webkit-box-orient: vertical;
							-webkit-line-clamp: 3;
							overflow: hidden;
							font-family: "楷体", KaiTi, serif;
							text-indent: 2em;
							letter-spacing: 1rpx;
							text-shadow: 0 1px 1px rgba(0, 0, 0, 0.05);
							position: relative;
							padding: 10rpx 0;
								word-break: break-all;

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
						width: 100%;
						box-sizing: border-box;
						justify-content: space-between;
						
						// 针对一张图片的情况
						&.post-images-one {
							justify-content: flex-start;

						image {
								width: 60%;
								height: 240rpx;
								margin-right: auto;
							}
						}
						
						// 针对两张图片的情况
						&.post-images-two {
							justify-content: space-between;
							
							image {
								width: 49%;
								height: 200rpx;
							}
						}
						
						// 针对三张及以上图片的情况
						&.post-images-three {
							justify-content: space-between;
							
							image {
								width: 32%;
								height: 180rpx;
							}
						}

						image {
							border-radius: 12rpx;
							object-fit: cover;
							box-shadow: 0 2rpx 8rpx rgba(30, 136, 229, 0.1);
							transition: all 0.3s ease;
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

							&:hover {
								transform: scale(1.02);
							}
						}
					}

					.post-footer {
						display: flex;
						justify-content: space-between;
							border-top: 2rpx solid rgba(30, 136, 229, 0.2);
						padding-top: 20rpx;
							flex-wrap: wrap;

						.action {
							display: flex;
							align-items: center;
							font-size: 24rpx;
								color: #666;
							padding: 8rpx 16rpx;
							border-radius: 20rpx;
							transition: all 0.3s ease;
								background-color: rgba(30, 136, 229, 0.05);
							backdrop-filter: blur(5px);
								border: 1rpx solid rgba(30, 136, 229, 0.1);
							position: relative;
							overflow: hidden;
								margin-bottom: 10rpx;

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

							uni-icons {
								margin-right: 6rpx;
							}

							&:active {
									background-color: rgba(30, 136, 229, 0.1);
								transform: scale(0.95);
							}
						}
					}
				}
			}

				// 网格模式（双列）
				&.grid {
					column-count: 2 !important; /* 设置为两列 */
					column-gap: 20rpx !important; /* 列间距 */
					padding: 0 20rpx !important;
					width: 100% !important;
					box-sizing: border-box !important;
					margin: 0 auto !important;
					min-height: 400rpx !important; /* 确保有足够的高度 */
					column-fill: balance !important; /* 平衡填充列 */
					
					.post-item {
						width: 100% !important;
						break-inside: avoid !important; /* 防止内容在列之间断开 */
						margin-bottom: 20rpx !important;
						background-color: #FFFFFF !important;
						backdrop-filter: blur(10px) !important;
						border-radius: 16rpx !important;
						padding: 0 !important;
						box-shadow: 0 4rpx 16rpx rgba(30, 136, 229, 0.1) !important;
						border: none !important;
						transition: all 0.3s ease !important;
						animation: slideUp 0.5s ease-out !important;
						position: relative !important;
						overflow: hidden !important;
						display: inline-block !important; /* 保证元素在列内正确显示 */
						box-sizing: border-box !important;
						height: fit-content !important; /* 适应内容高度 */
						grid-auto-flow: dense !important; /* 瀑布流布局 */
						grid-auto-rows: auto !important; /* 自动行高 */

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

						.post-content {
							height: 100%;
							display: flex;
							flex-direction: column;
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
							/* 没有图片的帖子，设置最小高度，让内容更加丰富 */
							min-height: 80rpx;
						}

						.post-info-bar {
							display: flex;
							justify-content: space-between;
							align-items: center;
							border-top: 1rpx solid rgba(30, 136, 229, 0.1);
							padding: 12rpx 16rpx;
							margin-top: auto;
							
							.user-info {
								display: flex;
								align-items: center;
								flex: 1;
								overflow: hidden;
								
								.user-avatar {
									width: 40rpx;
									height: 40rpx;
									border-radius: 50%;
									margin-right: 10rpx;
									flex-shrink: 0;
									border: 1rpx solid rgba(30, 136, 229, 0.2);
									background-color: #f5f9fc; /* 添加背景色 */
									object-fit: cover; /* 确保图片正确填充 */
									background-image: url('/static/logo.png'); /* 添加默认背景图片 */
									background-size: cover; /* 确保背景图片覆盖整个区域 */
									background-position: center; /* 居中背景图片 */
								}

								.username {
									font-size: 22rpx;
									color: #666;
									white-space: nowrap;
									overflow: hidden;
									text-overflow: ellipsis;
									flex: 1;
								}
							}
							
							.view-count {
								display: flex;
								align-items: center;
								font-size: 20rpx;
								color: #999;
								
								uni-icons {
									margin-right: 4rpx;
								}
							}
						}
					}
				}
			}
		}
	}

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
	}

	.share-content {
		width: 100%;
		background-color: #fff;
		border-radius: 24rpx 24rpx 0 0;
		padding-top: 25rpx;
		animation: slide-up 0.3s ease-out;
	}

	.share-header {
		display: flex;
		justify-content: center;
		align-items: center;
		position: relative;
		padding: 0 30rpx 15rpx;
	}

	.share-title {
		font-size: 28rpx;
		font-weight: 500;
		text-align: center;
		color: #333;
	}

	.close-btn {
		position: absolute;
		right: 30rpx;
		top: 0;
		padding: 10rpx;
		background: none;
	}

	.close-icon {
		font-size: 32rpx;
		color: #333;
	}

	.share-options {
		display: flex;
		flex-wrap: wrap;
		justify-content: space-around;
		padding: 20rpx 20rpx 30rpx;
	}

	.share-item {
		width: 25%;
		display: flex;
		flex-direction: column;
		align-items: center;
		margin-bottom: 30rpx;
		background: none;
		border: none;
		
		&:active {
			transform: scale(0.95);
		}
		
		text {
			font-size: 22rpx;
			margin-top: 6rpx;
		}
	}

	.share-icon {
		width: 80rpx;
		height: 80rpx;
		border-radius: 50%;
		margin-bottom: 10rpx;
		display: flex;
		align-items: center;
		justify-content: center;
		
		image {
			width: 70%;
			height: 70%;
		}
	}

	.wechat {
		background-color: #07C160;
	}

	.moments {
		background-color: #50b674;
	}

	.qq {
		background-color: #12B7F5;
	}

	.qzone {
		background-color: #FFCB63;
	}

	.poster {
		background-color: #FF2442;
	}

	.link {
		background-color: #8668D1;
	}

	.share-cancel {
		height: 80rpx;
		display: flex;
		align-items: center;
		justify-content: center;
		font-size: 26rpx;
		color: #333;
		border-top: 1px solid #eee;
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
		background: linear-gradient(135deg, #FF8F1F, #FA541C);
		color: #fff;
		border-radius: 35rpx;
		font-size: 26rpx;
		display: flex;
		align-items: center;
		justify-content: center;
		box-shadow: 0 4rpx 16rpx rgba(250, 84, 28, 0.4);
		border: none;
	}

	@keyframes slide-up {
		0% { transform: translateY(100%); }
		100% { transform: translateY(0); }
	}

	.user-features {
		margin-top: 20rpx;
		padding: 0 20rpx;
		position: relative;

		&::before {
			content: '';
			position: absolute;
			top: -20rpx;
			left: 50%;
			transform: translateX(-50%);
			width: 200rpx;
			height: 4rpx;
			background: linear-gradient(90deg,
					transparent 0%,
					rgba(30, 136, 229, 0.3) 50%,
					transparent 100%);
		}

		.feature-item {
			display: flex;
			align-items: center;
			padding: 16rpx 20rpx;
			font-size: 26rpx;
			color: #333333;
			transition: all 0.3s ease;
			position: relative;
			overflow: hidden;
			background-color: #FFFFFF;
			border-radius: 16rpx;
			box-shadow: 0 4rpx 16rpx rgba(30, 136, 229, 0.1);
			margin: 10rpx 0;

			&:active {
				transform: translateY(2rpx);
				box-shadow: 0 2rpx 8rpx rgba(30, 136, 229, 0.05);
			}

			.feature-icon {
				margin-right: 10rpx;
			}

			.feature-arrow {
				margin-left: auto;
			}
		}
	}

	// 添加空数据提示的样式
	.empty-data {
		display: flex;
		flex-direction: column;
		align-items: center;
		justify-content: center;
		padding: 100rpx 0;
		width: 100%;
		position: relative;
		column-span: all; /* 确保在column布局中跨越所有列 */
		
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
</style>