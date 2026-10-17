<template>
	<view class="ar-container">
		<!-- 顶部标题区域 -->
		<view class="header" :style="{ paddingTop: statusBarHeight + 'px' }">
			<!-- 返回按钮 -->
			<view class="back-btn" @tap="goBack">
				<uni-icons type="back" size="22" color="#fff"></uni-icons>
			</view>

			<view class="title-box">
				<text class="title">AR互动</text>
				<text class="subtitle">畅享沉浸式AR互动体验</text>
			</view>
		</view>

		<!-- 类别筛选标签 -->
		<view class="filter-tabs">
			<view class="tab-item" v-for="(tab, index) in filterTabs" :key="index" :class="{'active': activeTab === index}"
				@tap="switchTab(index)">
				<text>{{ tab.name }}</text>
			</view>
		</view>

		<!-- 加载状态 -->
		<view class="loading-container" v-if="isLoading">
			<view class="loading-spinner"></view>
			<text class="loading-text">加载中...</text>
		</view>

		<!-- 错误状态 -->
		<view class="error-container" v-else-if="error">
			<view class="error-icon">⚠️</view>
			<text class="error-text">{{ error }}</text>
			<view class="retry-btn" @tap="loadARExperiences">重试</view>
		</view>

		<!-- AR体验列表 -->
		<scroll-view class="ar-list" v-else scroll-y="true" enable-flex="true" @scrolltolower="onLoadMore"
			lower-threshold="100">
			<view class="ar-item" v-for="(item, index) in filteredARExperiences" :key="item.id"
				:class="{'ar-item-enter': !isLoading}" :style="{animationDelay: index * 0.1 + 's'}"
				@tap="goToARExperience(item.id)">
				<!-- 图片容器 -->
				<view class="ar-image-container">
					<image class="ar-image" :src="item.image" mode="aspectFill"></image>
					<view class="image-overlay"></view>

					<!-- 标签和评分 -->
					<view class="badges-container">
						<view class="experience-tag">{{ item.tag || '体验说明' }}</view>
						<view class="rating-badge" v-if="item.rating">
							<text class="rating-text">{{ parseFloat(item.rating).toFixed(1) }}</text>
							<text class="rating-star">★</text>
						</view>
					</view>


				</view>

				<!-- 内容区域 -->
				<view class="ar-content">
					<view class="ar-header">
						<view class="title-row">
							<view class="ar-category" v-if="item.category">{{ item.category }}</view>
							<view class="ar-title">{{ item.title }}</view>
							<view class="favorite-btn" @tap.stop="toggleFavorite(item)" :class="{'favorited': item.isFavorited}">
								<uni-icons :type="item.isFavorited ? 'heart-filled' : 'heart'" size="16"
									:color="item.isFavorited ? '#FF6B6B' : '#999'"></uni-icons>
							</view>
						</view>
					</view>

					<view class="ar-description" v-if="item.description">{{ item.description }}</view>

					<!-- 底部信息和按钮 -->
					<view class="ar-footer">
						<view class="ar-stats">
							<view class="stat-item" v-if="item.experience_count">
								<uni-icons type="eye" size="14" color="#999"></uni-icons>
								<text class="stat-text">{{ formatCount(item.experience_count) }}次体验</text>
							</view>
							<view class="stat-item" v-if="item.view_count">
								<uni-icons type="heart" size="14" color="#999"></uni-icons>
								<text class="stat-text">{{ formatCount(item.view_count) }}人喜欢</text>
							</view>
						</view>
						<view class="experience-btn">
							<uni-icons type="play-filled" size="16" color="#fff"></uni-icons>
							<text class="btn-text">立即体验</text>
						</view>
					</view>
				</view>
			</view>

			<!-- 空状态 -->
			<view class="empty-container" v-if="filteredARExperiences.length === 0">
				<view class="empty-icon">🔍</view>
				<text class="empty-text">{{ arExperiences.length === 0 ? '暂无AR体验' : '该分类下暂无AR体验' }}</text>
				<view class="retry-btn" @tap="loadARExperiences">刷新</view>
			</view>

			<!-- 加载更多 -->
			<view class="load-more-container" v-if="hasMore && filteredARExperiences.length > 0">
				<view class="load-more-spinner" v-if="loadingMore"></view>
				<text class="load-more-text">{{ loadingMore ? '加载中...' : '上拉加载更多' }}</text>
			</view>

			<!-- 没有更多 -->
			<view class="no-more-container" v-if="!hasMore && filteredARExperiences.length > 0">
				<text class="no-more-text">—— 没有更多了 ——</text>
			</view>
		</scroll-view>

		<!-- 底部装饰 -->
		<view class="bottom-decoration">
			<view class="deco-pattern"></view>
		</view>
	</view>
</template>

<script>
	import api from '@/api/index.js'

	export default {
		data() {
			return {
				statusBarHeight: 0,
				arExperiences: [],
				isLoading: true,
				error: null,
				// 分页相关
				currentPage: 1,
				pageSize: 10,
				hasMore: true,
				loadingMore: false,

				// 分类筛选相关
				filterTabs: [{
						name: '全部',
						type: 'all'
					},
					{
						name: 'AR地标',
						type: 'AR地标'
					},
					{
						name: 'AR放置',
						type: 'AR放置'
					},
					{
						name: 'AR试戴',
						type: 'AR试戴'
					},
					{
						name: 'AR识别',
						type: 'AR识别'
					}
				],
				activeTab: 0 // 当前激活的标签
			};
		},
		computed: {
			// 根据分类过滤AR体验
			filteredARExperiences() {
				// 如果选择的是"全部"标签，返回所有AR体验
				if (this.activeTab === 0) return this.arExperiences;

				// 根据选中的标签类型进行分类筛选
				const tabType = this.filterTabs[this.activeTab].type;
				return this.arExperiences.filter(experience => {
					// 根据category字段进行筛选
					return experience.category === tabType;
				});
			}
		},
		async onLoad(options) {
			this.statusBarHeight = uni.getSystemInfoSync().statusBarHeight;

			// 如果传入了tab参数，设置对应的活跃标签
			if (options.tab && !isNaN(options.tab)) {
				const tabIndex = parseInt(options.tab);
				if (tabIndex >= 0 && tabIndex < this.filterTabs.length) {
					this.activeTab = tabIndex;
					console.log(`设置AR页面激活标签为: ${this.filterTabs[tabIndex].name}`);
				}
			}

			await this.loadARExperiences();
			// #ifdef APP-PLUS
			this.getPermission()
			// #endif
		},
		onShow() {
			// #ifdef MP-WEIXIN
			// 检查是否从 AR 体验返回
			const lastPage = uni.getStorageSync('lastPage');
			if (lastPage === 'ARWebview') {
				console.log('从 AR 体验返回');
				// 清除缓存
				uni.removeStorageSync('lastPage');
			}
			// #endif
		},
		methods: {
			goBack() {
				uni.navigateBack();
			},
			// 获取权限
			async getPermission() {
				if (plus.os.name != 'iOS') {
					plus.android.requestPermissions(['android.permission.CAMERA'], (e) => {
						if (e.deniedAlways.length > 0) {
							// 弹出提示框解释为何需要权限，引导用户打开设置页面开启  
							uni.showModal({
								title: '提示',
								content: '请打开手机相机相册功能（点击确定后在权限中授权相机相册功能）',
								success(res) {
									if (res.confirm) {
										var Intent = plus.android.importClass("android.content.Intent");
										var Settings = plus.android.importClass(
											"android.provider.Settings");
										var Uri = plus.android.importClass("android.net.Uri");
										var mainActivity = plus.android.runtimeMainActivity();
										var intent = new Intent();
										intent.setAction(Settings.ACTION_APPLICATION_DETAILS_SETTINGS);
										var uri = Uri.fromParts("package", mainActivity.getPackageName(),
											null);
										intent.setData(uri);
										mainActivity.startActivity(intent);
									}
								}
							});
						} else if (e.deniedPresent.length > 0) { //权限被临时拒绝  
							// 弹出提示框解释为何需要权限，可再次调用plus.android.requestPermissions申请权限  
							uni.showModal({
								title: '提示',
								content: '请打开手机相机功能（点击确定后在权限中授权相机功能）',
								success(res) {
									if (res.confirm) {
										var Intent = plus.android.importClass("android.content.Intent");
										var Settings = plus.android.importClass(
											"android.provider.Settings");
										var Uri = plus.android.importClass("android.net.Uri");
										var mainActivity = plus.android.runtimeMainActivity();
										var intent = new Intent();
										intent.setAction(Settings.ACTION_APPLICATION_DETAILS_SETTINGS);
										var uri = Uri.fromParts("package", mainActivity.getPackageName(),
											null);
										intent.setData(uri);
										mainActivity.startActivity(intent);
									}
								}
							});
						}
					})
				}
			},
			// 加载AR体验列表
			async loadARExperiences(isLoadMore = false) {
				if (!isLoadMore) {
					this.isLoading = true;
					this.currentPage = 1;
					this.hasMore = true;
				}
				if (isLoadMore) {
					this.loadingMore = true;
				}
				this.error = null;

				try {
					console.log(`开始加载AR体验列表... 页码: ${this.currentPage}, 每页: ${this.pageSize}`);
					const res = await api.arExperiences.getARExperiencesList({
						page: this.currentPage,
						page_size: this.pageSize,
						status: 1 // 只获取启用的体验
					});

					console.log('AR体验列表响应:', res);

					if (res.code === 200 && res.data && res.data.experiences) {
						// 处理图片URL和收藏状态
						const newExperiences = res.data.experiences.map(item => ({
							...item,
							image: api.arExperiences.getImageUrl(item.image),
							isFavorited: false // 默认未收藏，后续会检查实际状态
						}));

						if (this.currentPage === 1) {
							// 首次加载，替换数据
							this.arExperiences = newExperiences;
						} else {
							// 加载更多，追加数据
							this.arExperiences = [...this.arExperiences, ...newExperiences];
						}

						// 判断是否还有更多数据
						this.hasMore = newExperiences.length >= this.pageSize;

						// 只在首次加载时检查收藏状态，避免加载更多时重新渲染
						if (this.currentPage === 1) {
							this.checkFavoriteStatus();
						}

						console.log('AR体验列表处理完成:', this.arExperiences);
					} else {
						throw new Error(res.message || '获取AR体验列表失败');
					}
				} catch (error) {
					console.error('加载AR体验列表失败:', error);
					this.error = error.message || '网络错误，请稍后重试';

					// 仅在首次加载失败时使用备用数据
					if (this.currentPage === 1 && this.arExperiences.length === 0) {
						this.arExperiences = [{
								id: 1,
								title: 'AR立体插画-光',
								image: '/static/index/AR.png',
								url: 'https://www.kivicube.com/scenes/2UkKrw459l6POT12d5PS897761kn7oz7',
								tag: '体验说明',
								description: '通过AR技术体验光影艺术的魅力，在虚拟空间中与光线互动，创造属于你的艺术作品。',
								category: 'AR互动',
								difficulty: 1,
								duration: 15,
								rating: 4.8
							},
							{
								id: 2,
								title: 'AR龙舟',
								image: '/static/index/heritage.png',
								url: 'https://www.kivicube.com/scenes/fK75Ay45219974ZV8iFlh92vD8kxN20S',
								tag: '文化体验',
								description: '体验传统龙舟文化，通过AR技术观看龙舟竞渡的精彩场面，感受中华传统文化的魅力。',
								category: '历史重现',
								difficulty: 2,
								duration: 20,
								rating: 4.6
							}
						];

						uni.showToast({
							title: '使用离线数据',
							icon: 'none',
							duration: 2000
						});
					}
				} finally {
					this.isLoading = false;
					this.loadingMore = false;

				}
			},

			goToARExperience(id) {
				const experience = this.arExperiences.find(item => item.id === id);
				if (!experience) return;

				// 增加体验次数
				this.increaseExperienceCount(id);

				// #ifdef MP-WEIXIN
				// 保存当前状态
				uni.setStorageSync('lastARExperience', {
					id,
					title: experience.title,
					url: experience.url
				});
				// #endif

				// 统一使用 ARWebview 页面处理所有 AR 体验
				uni.navigateTo({
					url: `/pages/AR/ARWebview?url=${encodeURIComponent(experience.url)}&title=${encodeURIComponent(experience.title)}`,
					success: () => {
						console.log('跳转到 AR 体验页面');
					},
					fail: (err) => {
						console.error('跳转失败:', err);
						uni.showToast({
							title: '打开失败，请重试',
							icon: 'none'
						});
					}
				});
			},

			// 增加体验次数
			async increaseExperienceCount(id) {
				try {
					await api.arExperiences.increaseExperienceCount(id);
					console.log('增加AR体验次数成功:', id);
				} catch (error) {
					console.error('增加AR体验次数失败:', error);
					// 不影响用户体验，静默失败
				}
			},



			// 上拉加载更多
			async onLoadMore() {
				if (!this.hasMore || this.loadingMore) return;

				this.currentPage++;
				await this.loadARExperiences(true);
			},

			// 格式化数字显示
			formatCount(count) {
				if (!count) return '0';
				if (count >= 10000) {
					return Math.floor(count / 1000) / 10 + 'w';
				}
				if (count >= 1000) {
					return Math.floor(count / 100) / 10 + 'k';
				}
				return count.toString();
			},

			// 切换分类标签
			switchTab(index) {
				if (this.activeTab === index) return;
				this.activeTab = index;

				// 切换动画效果
				uni.vibrateShort({
					success: function() {
						console.log('切换AR分类标签触感反馈');
					}
				});

				console.log(`切换到AR分类: ${this.filterTabs[index].name}`);
			},

			// 检查收藏状态
			async checkFavoriteStatus() {
				try {
					const token = uni.getStorageSync('token');
					if (!token) return; // 未登录不检查收藏状态

					// 获取用户的AR体验收藏列表
					const result = await api.favorites.getFavoritesList(7); // 7是AR体验类型
					if (result && result.code === 200 && result.data) {
						const favoriteIds = result.data.map(item => item.targetId);

						// 使用Vue.set更新收藏状态，避免直接修改导致的重新渲染问题
						this.arExperiences.forEach((experience, index) => {
							const isFavorited = favoriteIds.includes(experience.id);
							if (experience.isFavorited !== isFavorited) {
								this.$set(this.arExperiences[index], 'isFavorited', isFavorited);
							}
						});
					}
				} catch (error) {
					console.error('检查收藏状态失败:', error);
				}
			},

			// 切换收藏状态
			async toggleFavorite(item) {
				try {
					// 检查是否登录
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
						title: item.isFavorited ? '取消收藏中...' : '收藏中...'
					});

					let result;
					if (item.isFavorited) {
						// 取消收藏
						result = await api.favorites.deleteFavorite(item.id, 7); // 7是AR体验类型
					} else {
						// 添加收藏
						result = await api.favorites.addFavorite(item.id, 7); // 7是AR体验类型
					}

					if (result && result.code === 200) {
						// 更新本地状态
						item.isFavorited = !item.isFavorited;

						uni.showToast({
							title: item.isFavorited ? '收藏成功' : '已取消收藏',
							icon: 'success'
						});
					} else {
						uni.showToast({
							title: result?.message || '操作失败',
							icon: 'none'
						});
					}
				} catch (error) {
					console.error('收藏操作失败:', error);
					uni.showToast({
						title: '操作失败，请重试',
						icon: 'none'
					});
				} finally {
					uni.hideLoading();
				}
			}
		}
	};
</script>

<style lang="scss">
	.ar-container {
		min-height: 100vh;
		background-color: #F9FCFF;
		padding-bottom: 120rpx;
		position: relative;
		overflow-x: hidden;
		width: 100%;
		box-sizing: border-box;

		/* 顶部标题区域 */
		.header {
			background: linear-gradient(135deg, #5DAE9E 0%, #6ECFC4 50%, #8EDCE0 100%);
			padding: 120rpx 40rpx 100rpx;
			position: relative;
			border-bottom-left-radius: 40rpx;
			border-bottom-right-radius: 40rpx;
			box-shadow: 0 6rpx 20rpx rgba(93, 174, 158, 0.15);

			// 返回按钮
			.back-btn {
				position: absolute;
				left: 30rpx;
				top: 90rpx;
				width: 64rpx;
				height: 64rpx;
				background: rgba(0, 0, 0, 0.15);
				border-radius: 50%;
				display: flex;
				align-items: center;
				justify-content: center;
				transition: all 0.3s ease;
				z-index: 10;

				&:active {
					transform: scale(0.9);
					background: rgba(0, 0, 0, 0.25);
				}

				&::after {
					content: '';
					position: absolute;
					top: 0;
					left: 0;
					right: 0;
					bottom: 0;
					border-radius: 50%;
					border: 1px solid rgba(255, 255, 255, 0.2);
					box-sizing: border-box;
				}
			}

			&::after {
				content: '';
				position: absolute;
				bottom: 0;
				left: 0;
				right: 0;
				height: 60rpx;
				background: linear-gradient(to top, rgba(255, 255, 255, 0.1), transparent);
				border-bottom-left-radius: 40rpx;
				border-bottom-right-radius: 40rpx;
			}

			// 装饰图案
			&::before {
				content: '';
				position: absolute;
				right: 40rpx;
				top: 80rpx;
				width: 120rpx;
				height: 120rpx;
				background-image: radial-gradient(circle, rgba(255, 255, 255, 0.15) 1px, transparent 2px);
				background-size: 18rpx 18rpx;
				border-radius: 50%;
				opacity: 0.8;
			}

			.title-box {
				padding-left: 50rpx;
				padding-top: 60rpx;

				.title {
					font-size: 48rpx;
					color: #ffffff;
					font-weight: 600;
					margin-bottom: 12rpx;
					display: block;
					text-shadow: 0 4rpx 8rpx rgba(0, 0, 0, 0.2);
				}

				.subtitle {
					font-size: 28rpx;
					color: rgba(255, 255, 255, 0.9);
					font-weight: 400;
				}
			}
		}

		/* 类别筛选标签 */
		.filter-tabs {
			display: flex;
			justify-content: space-between;
			padding: 0 30rpx;
			margin: -50rpx auto 30rpx;
			position: relative;
			z-index: 10;

			.tab-item {
				background: #fff;
				flex: 1;
				margin: 0 8rpx;
				padding: 20rpx 0;
				text-align: center;
				border-radius: 16rpx;
				box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.08);
				position: relative;
				transition: all 0.3s ease;

				&:first-child {
					margin-left: 0;
				}

				&:last-child {
					margin-right: 0;
				}

				text {
					font-size: 24rpx;
					color: #666;
					font-weight: 500;
					transition: all 0.3s ease;
				}

				&::after {
					content: '';
					position: absolute;
					bottom: 10rpx;
					left: 50%;
					transform: translateX(-50%);
					width: 0;
					height: 4rpx;
					background: linear-gradient(to right, #5DAE9E, #6ECFC4);
					border-radius: 4rpx;
					transition: all 0.3s ease;
				}

				&.active {
					background: rgba(255, 255, 255, 0.95);
					box-shadow: 0 6rpx 16rpx rgba(93, 174, 158, 0.15);
					transform: translateY(-4rpx);

					text {
						color: #5DAE9E;
						font-weight: 600;
					}

					&::after {
						width: 40rpx;
					}
				}

				&:active {
					transform: scale(0.95);
				}
			}
		}

		/* 加载状态 */
		.loading-container {
			display: flex;
			flex-direction: column;
			align-items: center;
			justify-content: center;
			padding: 100rpx 30rpx;

			.loading-spinner {
				width: 60rpx;
				height: 60rpx;
				border: 6rpx solid rgba(93, 174, 158, 0.2);
				border-top: 6rpx solid #5DAE9E;
				border-radius: 50%;
				animation: spin 1s linear infinite;
			}

			.loading-text {
				margin-top: 20rpx;
				font-size: 28rpx;
				color: #5DAE9E;
			}
		}

		/* 错误状态 */
		.error-container {
			display: flex;
			flex-direction: column;
			align-items: center;
			justify-content: center;
			padding: 100rpx 30rpx;

			.error-icon {
				font-size: 80rpx;
				margin-bottom: 20rpx;
			}

			.error-text {
				font-size: 28rpx;
				color: #666;
				margin-bottom: 30rpx;
				text-align: center;
			}

			.retry-btn {
				padding: 20rpx 40rpx;
				background: linear-gradient(to right, #5DAE9E, #6ECFC4);
				color: #fff;
				border-radius: 30rpx;
				font-size: 28rpx;

				&:active {
					opacity: 0.8;
				}
			}
		}

		/* 空状态 */
		.empty-container {
			display: flex;
			flex-direction: column;
			align-items: center;
			justify-content: center;
			padding: 100rpx 30rpx;

			.empty-icon {
				font-size: 80rpx;
				margin-bottom: 20rpx;
				opacity: 0.5;
			}

			.empty-text {
				font-size: 28rpx;
				color: #999;
				margin-bottom: 30rpx;
			}

			.retry-btn {
				padding: 20rpx 40rpx;
				background: linear-gradient(to right, #5DAE9E, #6ECFC4);
				color: #fff;
				border-radius: 30rpx;
				font-size: 28rpx;

				&:active {
					opacity: 0.8;
				}
			}
		}

		/* AR体验列表 */
		.ar-list {
			min-height: calc(100vh - 300rpx);
			max-height: calc(100vh - 300rpx);
			padding: 30rpx 16rpx;
			margin-top: -20rpx;
			position: relative;
			z-index: 10;
			box-sizing: border-box;

			.ar-item {
				position: relative;
				margin-bottom: 30rpx;
				border-radius: 24rpx;
				overflow: hidden;
				background-color: #fff;
				box-shadow: 0 8rpx 40rpx rgba(0, 0, 0, 0.08);
				transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
				border: 1px solid rgba(93, 174, 158, 0.08);
				box-sizing: border-box;
				width: 100%;

				&:active {
					transform: translateY(2rpx) scale(0.98);
					box-shadow: 0 4rpx 20rpx rgba(0, 0, 0, 0.12);
				}

				/* 图片容器 */
				.ar-image-container {
					position: relative;
					height: 320rpx;
					overflow: hidden;

					.ar-image {
						width: 100%;
						height: 100%;
						display: block;
						transition: transform 0.6s ease;
					}

					.image-overlay {
						position: absolute;
						top: 0;
						left: 0;
						right: 0;
						bottom: 0;
						background: linear-gradient(180deg,
								rgba(0, 0, 0, 0.2) 0%,
								transparent 40%,
								transparent 60%,
								rgba(0, 0, 0, 0.4) 100%);
						pointer-events: none;
					}

					/* 标签容器 */
					.badges-container {
						position: absolute;
						top: 16rpx;
						right: 16rpx;
						display: flex;
						flex-direction: column;
						gap: 8rpx;
						max-width: calc(100% - 32rpx);

						.experience-tag {
							background: linear-gradient(135deg, rgba(93, 174, 158, 0.95), rgba(110, 207, 196, 0.95));
							backdrop-filter: blur(10rpx);
							color: #fff;
							padding: 8rpx 16rpx;
							border-radius: 20rpx;
							font-size: 22rpx;
							font-weight: 500;
							box-shadow: 0 4rpx 16rpx rgba(93, 174, 158, 0.3);
							white-space: nowrap;
							overflow: hidden;
							text-overflow: ellipsis;
							max-width: 200rpx;
						}

						.rating-badge {
							background: linear-gradient(135deg, rgba(255, 184, 0, 0.95), rgba(255, 160, 0, 0.95));
							backdrop-filter: blur(10rpx);
							color: #fff;
							padding: 6rpx 12rpx;
							border-radius: 16rpx;
							display: flex;
							align-items: center;
							align-self: flex-end;
							box-shadow: 0 2rpx 12rpx rgba(255, 184, 0, 0.4);

							.rating-text {
								font-size: 20rpx;
								font-weight: 600;
								margin-right: 3rpx;
							}

							.rating-star {
								font-size: 18rpx;
							}
						}
					}


				}

				/* 内容区域 */
				.ar-content {
					padding: 24rpx;

					.ar-header {
						margin-bottom: 16rpx;

						.title-row {
							display: flex;
							align-items: flex-start;
							gap: 12rpx;
							flex-wrap: wrap;

							.ar-title {
								font-size: 32rpx;
								font-weight: 700;
								color: #1a1a1a;
								line-height: 1.3;
								margin: 0;
								flex: 1;
							}

							.ar-category {
								font-size: 20rpx;
								color: #5DAE9E;
								font-weight: 500;
								padding: 6rpx 12rpx;
								background: rgba(93, 174, 158, 0.1);
								border-radius: 12rpx;
								white-space: nowrap;
								flex-shrink: 0;
								align-self: flex-start;
								margin-top: 2rpx;
								order: -1;
							}

							.favorite-btn {
								width: 36rpx;
								height: 36rpx;
								display: flex;
								align-items: center;
								justify-content: center;
								background: rgba(255, 107, 107, 0.1);
								border-radius: 50%;
								transition: all 0.3s ease;
								flex-shrink: 0;
								align-self: flex-start;
								margin-top: 2rpx;

								&.favorited {
									background: rgba(255, 107, 107, 0.15);
									transform: scale(1.1);
								}

								&:active {
									transform: scale(0.9);
								}
							}
						}
					}

					.ar-description {
						font-size: 26rpx;
						color: #666;
						line-height: 1.5;
						margin-bottom: 20rpx;
						display: -webkit-box;
						-webkit-box-orient: vertical;
						-webkit-line-clamp: 2;
						line-clamp: 2;
						overflow: hidden;
					}

					/* 底部区域 */
					.ar-footer {
						display: flex;
						justify-content: space-between;
						align-items: center;

						.ar-stats {
							display: flex;
							gap: 16rpx;

							.stat-item {
								display: flex;
								align-items: center;
								gap: 4rpx;

								.stat-text {
									font-size: 22rpx;
									color: #999;
								}
							}
						}

						.experience-btn {
							background: linear-gradient(135deg, #5DAE9E, #6ECFC4);
							color: #fff;
							padding: 12rpx 24rpx;
							border-radius: 24rpx;
							display: flex;
							align-items: center;
							gap: 6rpx;
							box-shadow: 0 6rpx 20rpx rgba(93, 174, 158, 0.3);
							transition: all 0.3s ease;

							.btn-text {
								font-size: 26rpx;
								font-weight: 600;
							}

							&:active {
								transform: scale(0.95);
								box-shadow: 0 4rpx 12rpx rgba(93, 174, 158, 0.4);
							}
						}
					}
				}

				/* 悬停效果（仅适用于支持的设备） */
				&:hover {
					.ar-image {
						transform: scale(1.05);
					}
				}

				/* 加载完成时的入场动画 */
				&.ar-item-enter {
					animation: slideInUp 0.6s ease-out forwards;
				}
			}

			/* 加载更多容器 */
			.load-more-container {
				display: flex;
				flex-direction: column;
				align-items: center;
				justify-content: center;
				padding: 30rpx;

				.load-more-spinner {
					width: 40rpx;
					height: 40rpx;
					border: 4rpx solid rgba(93, 174, 158, 0.2);
					border-top: 4rpx solid #5DAE9E;
					border-radius: 50%;
					animation: spin 1s linear infinite;
					margin-bottom: 16rpx;
				}

				.load-more-text {
					font-size: 24rpx;
					color: #999;
				}
			}

			/* 没有更多容器 */
			.no-more-container {
				display: flex;
				justify-content: center;
				padding: 40rpx 30rpx;

				.no-more-text {
					font-size: 24rpx;
					color: #ccc;
				}
			}
		}

		/* 响应式设计 */
		@media screen and (min-width: 768rpx) {
			.filter-tabs {
				padding: 0 40rpx;
				margin: -50rpx auto 40rpx;

				.tab-item {
					margin: 0 12rpx;
					padding: 24rpx 0;

					text {
						font-size: 26rpx;
					}
				}
			}

			.ar-list {
				padding: 40rpx 24rpx;

				.ar-item {
					margin-bottom: 40rpx;

					.ar-image-container {
						height: 280rpx;
					}

					.ar-content {
						padding: 28rpx;

						.ar-header .title-row {
							.ar-title {
								font-size: 34rpx;
								flex: 1;
							}

							.ar-category {
								font-size: 22rpx;
								padding: 8rpx 16rpx;
								order: -1;
							}

							.favorite-btn {
								width: 40rpx;
								height: 40rpx;
							}
						}

						.ar-description {
							font-size: 28rpx;
						}
					}
				}
			}
		}

		/* 大屏设备优化 */
		@media screen and (min-width: 1200rpx) {
			.ar-list {
				display: grid;
				grid-template-columns: repeat(2, 1fr);
				gap: 30rpx;
				max-width: 1400rpx;
				margin: 0 auto;
				padding: 50rpx 30rpx;

				.ar-item {
					margin-bottom: 0;
				}
			}
		}

		/* 入场动画 */
		@keyframes slideInUp {
			0% {
				opacity: 0;
				transform: translateY(30rpx);
			}

			100% {
				opacity: 1;
				transform: translateY(0);
			}
		}

		// 动画定义
		@keyframes spin {
			0% {
				transform: rotate(0deg);
			}

			100% {
				transform: rotate(360deg);
			}
		}

		// 底部装饰
		.bottom-decoration {
			position: fixed;
			bottom: 0;
			left: 0;
			width: 100%;
			height: 80rpx;
			overflow: hidden;
			pointer-events: none;

			.deco-pattern {
				position: absolute;
				bottom: 0;
				left: 0;
				width: 100%;
				height: 30rpx;
				background-image:
					radial-gradient(circle at center, #5DAE9E 2px, transparent 2px),
					radial-gradient(circle at center, #5DAE9E 2px, transparent 2px);
				background-size: 24rpx 24rpx;
				background-position: 0 0, 12rpx 12rpx;
				opacity: 0.15;
			}

			&::after {
				content: '';
				position: absolute;
				bottom: 0;
				left: 0;
				width: 100%;
				height: 100%;
				background: linear-gradient(to top, rgba(249, 252, 255, 1) 0%, rgba(249, 252, 255, 0.9) 50%, rgba(249, 252, 255, 0) 100%);
			}
		}
	}
</style>