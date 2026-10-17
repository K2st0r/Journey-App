<template>
	<view class="index">
		<!-- 背景图 -->
		<view class="backdrop">
			<view class="overlay"></view>
			<view class="welcome-text">
				<text class="main-text">智"绘"日照</text>
				<text class="sub-text">穿越山海之间，遇见内心的风景</text>
			</view>
			<!-- 中国风装饰元素 -->
			<view class="chinese-decoration">
				<view class="cloud-1"></view>
				<view class="cloud-2"></view>
				<view class="mountain-1"></view>
				<view class="mountain-2"></view>
			</view>
		</view>

		<!-- 搜索框组件开始 -->
		<view class="custom-search" @tap="goToSearch">
			<view class="search-box">
				<uni-icons type="search" size="18" color="#1E88E5"></uni-icons>
				<text class="search-placeholder">搜索景点、文物、活动、门票</text>
			</view>
		</view>
		<!-- 搜索框组件结束 -->

		<!-- 功能区域模块开始 -->
		<view class="features">
			<!-- 功能项 -->
			<view class="one" v-for="(item, index) in features" :key="index" @tap="handleFeatureClick(item)">
				<view class="icon-wrapper" :class="`icon-${index}`">
					<image :src="item.icon" mode="aspectFit"></image>
				</view>
				<view class="text">{{ item.text }}</view>
			</view>
		</view>
		<!-- 功能区域模块结束 -->

		<!-- 热门经典模块开始 -->
		<view class="hot-spots">
			<!-- 标题 -->
			<view class="title">
				<view class="left">
					<text class="icon">📍</text>
					热门景点
				</view>
				<view class="right" @tap="gteMore">
					<text>更多景点</text>
					<uni-icons type="right" size="14" color="#666"></uni-icons>
				</view>
			</view>

			<!-- 景点分类标签 -->
			<view class="category-tabs">
				<scroll-view scroll-x="true" class="tabs-scroll" show-scrollbar="false">
					<view class="tabs-container">
						<view class="tab-item" 
							v-for="(tab, index) in categoryTabs" 
							:key="tab.key"
							:class="{ 'active': currentTag === tab.key }"
							@tap="switchCategory(tab)">
							<view class="tab-icon" v-if="tab.icon">{{ tab.icon }}</view>
							<text>{{ tab.name }}</text>
						</view>
					</view>
				</scroll-view>
			</view>

			<!-- 加载状态 -->
			<view class="loading-container" v-if="isLoading">
				<view class="loading-spinner"></view>
				<text class="loading-text">加载中...</text>
			</view>

			<!-- 列表 -->
			<view class="list" v-else>
				<view class="one" v-for="(item, index) in hotSpots" :key="index" @tap="viewSpot(item)">
					<view class="left">
						<image :src="getImageUrl(item.image)" mode="aspectFill" :show-menu-by-longpress="true" :fade-show="true" @error="imageLoadError(item)"></image>
						<view class="tag" :class="{ 'hot-tag': currentTag === 'hot' }" v-if="index < 3">TOP {{ index + 1 }}</view>
					</view>
					<view class="right">
						<view class="title">{{ item.name }}</view>
						<view class="desc">{{ item.desc }}</view>
						<view class="meta">
							<view class="rating">
								<uni-icons type="star-filled" size="12" color="#ff9900"></uni-icons>
								<text>{{ getRating(item) }}</text>
							</view>
							<view class="visits">
								<uni-icons type="eye" size="12" color="#666"></uni-icons>
								<text>{{ getVisitCount(item) }}</text>
							</view>
						</view>
					</view>
				</view>

				<!-- 无数据提示 -->
				<view class="empty-tip" v-if="hotSpots.length === 0">
					<image src="/static/empty.png" mode="aspectFit"></image>
					<text>暂无热门景点数据</text>
				</view>
			</view>
		</view>
		<!-- 热门经典模块结束 -->

		<!-- AI助手悬浮球 -->
		<view class="floating-ai-assistant" @tap="openAIAssistant">
			<view class="floating-button">
				<image src="/static/ai/xiaoyo.png" mode="aspectFit" class="ai-avatar"></image>
			</view>
			<view class="floating-hint">AI助手</view>
		</view>

		<!-- 底部装饰 -->
		<view class="bottom-decor"></view>

		<!-- AI助手全屏模态框 -->
		<view class="ai-modal" v-if="showAIModal" @tap="closeAIModal">
			<view class="ai-modal-content" @tap.stop>
				<view class="ai-modal-header">
					<view class="ai-modal-title">AI智能助手</view>
					<view class="ai-modal-close" @tap="closeAIModal">
						<uni-icons type="close" size="24" color="#666"></uni-icons>
					</view>
				</view>
				<view class="ai-modal-body">
					<web-view :src="aiAssistantUrl" class="ai-webview"></web-view>
				</view>
			</view>
		</view>
	</view>
</template>

<script>
	import api from '@/api/index.js';
	import imageCache from '@/utils/imageCache.js';
	// import CultureActivities from '@/components/culture-activities/index.vue'
	export default {
		// components: {
		// 	CultureActivities
		// },
		data() {
			return {
				hotSpots: [], // 热门景点数据
				isLoading: false, // 加载状态
				baseURL: 'http://192.168.194.9:8080',
				// 当前选中的标签
				currentTag: 'hot',
				// 当前滚动位置
				currentScrollTop: 0,
				// 保存的滚动位置
				savedScrollTop: 0,
				// 是否需要恢复滚动位置
				needRestoreScroll: false,
				// AI助手相关
				showAIModal: false, // 控制AI助手模态框显示
				aiAssistantUrl: 'https://www.zwolno.icu/174766490011645/apps/174772464740127?spm=a2ty02.30276013.0.0.714c74a1ydqZEA',
				// 景点分类标签
				categoryTabs: [
					{
						key: 'hot',
						name: '热门',
						icon: '🔥',
						tag: '' // 热门不使用特定标签，按评分和访问量排序
					},
					{
						key: 'family',
						name: '亲子游',
						icon: '',
						tag: '亲子游'
					},
					{
						key: 'photography',
						name: '摄影打卡',
						icon: '',
						tag: '摄影打卡'
					},
					{
						key: 'niche',
						name: '小众路线',
						icon: '',
						tag: '小众路线'
					}
				],
				features: [{
						icon: '/static/index/guide.png',
						text: '景点导览',
						path: '/pages/guide/guide'
					},
					{
						icon: '/static/index/AR.png',
						text: 'AR体验',
						path: '/pages/AR/AR'
					},
					{
						icon: '/static/index/heritage.png',
						text: '人文长廊',
						path: '/pages/culture/activities'
					},
					{
						icon: '/static/index/book.png',
						text: '景点预约',
						path: '/pages/index/booking/booking'
					}
				]
			}
		},
		onLoad() {
			imageCache.checkImageCache(); // 使用工具类检查图片缓存
			// 初始加载时不需要恢复滚动位置
			this.needRestoreScroll = false;
			this.getHomeData();
		},
		// 下拉刷新
		onPullDownRefresh() {
			// 下拉刷新时不需要恢复滚动位置
			this.needRestoreScroll = false;
			this.getHomeData(true);
		},
		// 监听页面滚动
		onPageScroll(e) {
			// 实时保存滚动位置
			this.currentScrollTop = e.scrollTop;
			// console.log('当前滚动位置:', e.scrollTop);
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
			// 获取首页数据
			getHomeData(isPullDown = false) {
				if (!isPullDown) {
					this.isLoading = true;
				}

				// 构建API请求参数
				let apiParams = { page: 1, page_size: 5 };
				
				// 根据当前选中的标签添加筛选参数
				const currentTabConfig = this.categoryTabs.find(tab => tab.key === this.currentTag);
				if (currentTabConfig && currentTabConfig.tag) {
					apiParams.tag = currentTabConfig.tag;
				}

				console.log('API请求参数:', apiParams, '当前标签:', this.currentTag);

				// 使用建筑API获取首页数据
				api.buildings.getBuildingList(apiParams)
					.then(res => {
						console.log('首页数据:', res);
						if (res && res.code === 200 && res.data && res.data.buildings) {
							// 获取成功，更新热门景点数据
							this.hotSpots = res.data.buildings.map(building => {
								const defaultImage = '/static/spot-default.png';
								let imageUrl = defaultImage;

								if (building.image) {
									// 使用image作为图片路径，正确处理相对路径
									if (building.image.startsWith('http')) {
										imageUrl = building.image;
									} else if (building.image.startsWith('/')) {
										imageUrl = `${this.baseURL}${building.image}`;
									} else {
										imageUrl = building.image;
									}
								}

								// 确保ID是数字类型，这对于detail页面很重要
								const numericId = parseInt(building.id);

								return {
									id: numericId || building.id, // 使用解析后的数字ID，如果解析失败则使用原始ID
									name: building.name || '未命名景点',
									desc: building.description || '暂无描述信息',
									image: imageUrl,
									// 直接使用数据库返回的数据
									rating: building.rating,
									visitCount: building.visitCount
								};
							});

							// 按评分排序（降序），评分高的排在前面
							this.hotSpots.sort((a, b) => {
								// 确保rating存在，如果不存在则默认为0
								const ratingA = a.rating || 0;
								const ratingB = b.rating || 0;
								
								return ratingB - ratingA;
							});

							// 成功获取数据显示提示
							if (isPullDown) {
								uni.showToast({
									title: '刷新成功',
									icon: 'success'
								});
							} else {
								// 不是下拉刷新时，恢复滚动位置
								this.$nextTick(() => {
									this.restoreScrollPosition();
								});
							}
						} else {
							// 获取失败，显示提示
							uni.showToast({
								title: res?.message || '获取数据失败',
								icon: 'none'
							});
						}
					})
					.catch(err => {
						// 请求出错
						console.error('请求首页数据出错:', err);
						uni.showToast({
							title: '网络请求失败',
							icon: 'none'
						});
					})
					.finally(() => {
						this.isLoading = false;
						// 停止下拉刷新动画
						uni.stopPullDownRefresh();
					});
			},

			// 获取景点评分 - 使用真实数据库数据
			getRating(item) {
				return item.rating ? item.rating.toFixed(1) : '4.8';
			},

			// 获取景点访问量 - 使用真实数据库数据
			getVisitCount(item) {
				return item.visitCount ? item.visitCount.toLocaleString() : '0';
			},

			// 获取图片URL，并处理错误情况
			getImageUrl(imageUrl) {
				return imageCache.getImageUrl(imageUrl, this.baseURL);
			},

			// 图片加载错误处理
			imageLoadError(item) {
				imageCache.handleImageError(item);
			},

			// 跳转到搜索页面
			goToSearch() {
				console.log('点击搜索框，跳转到综合搜索页面');
				uni.navigateTo({
					url: '/pages/search/comprehensive'
				});
			},

			// 处理功能点击
			handleFeatureClick(item) {
				uni.navigateTo({
					url: item.path
				});
			},

			// 查看景点详情
			viewSpot(spot) {
				console.log('查看景点:', spot, 'ID类型:', typeof spot.id);
				
				// 在跳转前增加浏览量
				api.buildings.increaseVisitCount(spot.id)
					.then(res => {
						console.log('浏览量增加成功:', res);
					})
					.catch(err => {
						console.log('增加浏览量失败:', err);
						// 即使增加浏览量失败也要继续跳转
					});
				
				// 跳转到详情页 - 修改为指向guide/detail
				uni.navigateTo({
					url: `/pages/guide/detail?id=${spot.id}`
				});
			},

			// 查看更多景点
			gteMore() {
				uni.navigateTo({
					url: '/pages/index/more'
				})
			},

			// 切换分类标签
			switchCategory(tab) {
				console.log('切换标签:', tab);
				
				// 如果是同一个标签，不重复加载
				if (this.currentTag === tab.key) {
					return;
				}
				
				// 保存当前滚动位置
				this.savedScrollTop = this.currentScrollTop;
				this.needRestoreScroll = true;
				console.log('保存滚动位置:', this.savedScrollTop);
				
				// 更新当前选中的标签
				this.currentTag = tab.key;
				
				// 重新加载数据
				this.getHomeData();
			},

			// 恢复滚动位置
			restoreScrollPosition() {
				if (this.needRestoreScroll && this.savedScrollTop > 0) {
					console.log('恢复滚动位置:', this.savedScrollTop);
					
					// 延迟一点时间确保DOM更新完成和渲染完成
					setTimeout(() => {
						console.log('执行滚动恢复到:', this.savedScrollTop);
						uni.pageScrollTo({
							scrollTop: this.savedScrollTop,
							duration: 300, // 使用短动画让用户看到滚动过程
							success: () => {
								console.log('滚动恢复成功');
							},
							fail: (err) => {
								console.error('滚动恢复失败:', err);
							}
						});
						// 恢复完成后重置标记
						this.needRestoreScroll = false;
						this.savedScrollTop = 0;
					}, 200);
				}
			},

			// 打开AI智能助手
			openAIAssistant() {
				console.log('打开AI智能助手');
				
				// 显示震动反馈
				uni.vibrateShort({
					type: 'medium'
				});
				
				// 显示AI助手模态框
				this.showAIModal = true;
			},

			// 关闭AI助手模态框
			closeAIModal() {
				this.showAIModal = false;
			}
		}
	}
</script>

<style scoped lang="scss">
	.index {
		background-color: #F9FCFF; // 更改为设计方案中的卡片背景色，更符合海洋主题
		min-height: 100vh;
		position: relative;
		overflow: hidden;

		.backdrop {
			background: linear-gradient(135deg,
					#1E88E5 0%, // 主色调
					#3498DB 25%,
					#4CA8DE 50%,
					#5DADE2 75%,
					#7FB3D5 100%); // 更改为蓝色系渐变，符合海洋主题
			width: 100%;
			height: 550rpx; // 保持背景高度
			border-bottom-left-radius: 80rpx;
			border-bottom-right-radius: 80rpx;
			position: relative;
			overflow: hidden;
			box-shadow: 0 12rpx 40rpx rgba(30, 136, 229, 0.3); // 调整阴影颜色

			// 顶部装饰图案
			&::before {
				content: '';
				position: absolute;
				top: 0;
				left: 0;
				right: 0;
				height: 160rpx;
				background: linear-gradient(to bottom,
						rgba(255, 255, 255, 0.2) 0%,
						rgba(255, 255, 255, 0.1) 50%,
						transparent 100%);
				backdrop-filter: blur(8rpx);
			}

			// 光晕效果增强
			&::after {
				content: '';
				position: absolute;
				top: -50%;
				left: -50%;
				right: -50%;
				bottom: -50%;
				background: radial-gradient(circle at center,
						rgba(255, 255, 255, 0.25) 0%,
						rgba(255, 255, 255, 0.15) 25%,
						transparent 50%);
				animation: rotateGradient 18s linear infinite;
			}

			.overlay {
				position: absolute;
				top: 0;
				left: 0;
				right: 0;
				bottom: 0;
				overflow: hidden;

				// 第一层装饰：波浪纹增强
				&::before {
					content: '';
					position: absolute;
					top: 0;
					left: -100%;
					width: 200%;
					height: 200%;
					background: repeating-linear-gradient(45deg,
							rgba(255, 255, 255, 0.1) 0%,
							rgba(255, 255, 255, 0.1) 1px,
							transparent 1px,
							transparent 12px);
					animation: moveWave 22s linear infinite;
				}

				// 第二层装饰：点状纹理增强
				&::after {
					content: '';
					position: absolute;
					top: 0;
					left: 0;
					right: 0;
					bottom: 0;
					background-image: radial-gradient(rgba(255, 255, 255, 0.15) 1px,
							transparent 1px);
					background-size: 28rpx 28rpx;
					animation: twinkle 5s ease-in-out infinite;
				}
			}

			.welcome-text {
				position: absolute;
				top: 160rpx; // 将标题区域进一步下移，从120rpx改为160rpx
				left: 50rpx;
				z-index: 2;

				.main-text {
					font-size: 72rpx;
					color: #ffffff;
					font-weight: 600;
					text-shadow: 0 8rpx 16rpx rgba(0, 0, 0, 0.4);
					display: block;
					margin-bottom: 30rpx;
					letter-spacing: 12rpx;
					position: relative;
					animation: fadeInUp 0.9s ease-out;

					&::after {
						content: '';
						position: absolute;
						bottom: -15rpx;
						left: 0;
						width: 180rpx;
						height: 8rpx;
						background: linear-gradient(to right,
								#FFA000, // 辅助色，金黄色，代表日照阳光
								rgba(255, 255, 255, 0));
						border-radius: 8rpx;
					}
				}

				.sub-text {
					font-size: 36rpx;
					color: rgba(255, 255, 255, 0.95);
					text-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.3);
					letter-spacing: 8rpx;
					position: relative;
					padding-left: 36rpx;
					animation: fadeInUp 0.9s ease-out 0.25s both;

					&::before {
						content: '';
						position: absolute;
						top: 50%;
						left: 0;
						width: 12rpx;
						height: 12rpx;
						background: #FFA000; // 改为辅助色的金黄色点
						border-radius: 50%;
						opacity: 0.9;
						transform: translateY(-50%);
						box-shadow: 0 0 12rpx rgba(255, 160, 0, 0.8); // 黄色光晕
					}
				}
			}

			// 中国风装饰元素增强
			.chinese-decoration {
				position: absolute;
				width: 100%;
				height: 100%;
				pointer-events: none;

				.cloud-1,
				.cloud-2 {
					position: absolute;
					width: 240rpx;
					height: 90rpx;
					border-radius: 50px;
					background: rgba(255, 255, 255, 0.15);
					backdrop-filter: blur(4rpx);
				}

				.cloud-1 {
					top: 60rpx;
					right: 80rpx;
					animation: floatCloud 15s ease-in-out infinite;

					&::before,
					&::after {
						content: '';
						position: absolute;
						border-radius: 50%;
						background: rgba(255, 255, 255, 0.15);
						backdrop-filter: blur(4rpx);
					}

					&::before {
						width: 110rpx;
						height: 110rpx;
						top: -45rpx;
						left: 20rpx;
					}

					&::after {
						width: 90rpx;
						height: 90rpx;
						top: -35rpx;
						right: 40rpx;
					}
				}

				.cloud-2 {
					top: 180rpx;
					left: -30rpx;
					width: 200rpx;
					height: 70rpx;
					animation: floatCloud 18s ease-in-out 2s infinite reverse;

					&::before,
					&::after {
						content: '';
						position: absolute;
						border-radius: 50%;
						background: rgba(255, 255, 255, 0.15);
						backdrop-filter: blur(4rpx);
					}

					&::before {
						width: 90rpx;
						height: 90rpx;
						top: -35rpx;
						left: 10rpx;
					}

					&::after {
						width: 70rpx;
						height: 70rpx;
						top: -25rpx;
						right: 30rpx;
					}
				}

				.mountain-1,
				.mountain-2 {
					position: absolute;
					bottom: 0;
					width: 0;
					height: 0;
					border-style: solid;
				}

				.mountain-1 {
					right: 150rpx;
					border-width: 0 180rpx 140rpx 180rpx;
					border-color: transparent transparent rgba(255, 255, 255, 0.08) transparent;
				}

				.mountain-2 {
					right: -30rpx;
					border-width: 0 140rpx 200rpx 140rpx;
					border-color: transparent transparent rgba(255, 255, 255, 0.06) transparent;
				}
			}
		}

		.custom-search {
			position: relative;
			width: 680rpx;
			margin: -200rpx auto 0; // 搜索框的位置下移，从-250rpx改为-200rpx
			z-index: 10;
			
			.search-box {
				background-color: rgba(255, 255, 255, 0.98);
				box-shadow: 0 16rpx 40rpx rgba(30, 136, 229, 0.15);
				border-radius: 90rpx;
				padding: 24rpx 40rpx;
				transition: all 0.3s ease;
				display: flex;
				align-items: center;
				height: 88rpx;
				box-sizing: border-box;
				
				&:active {
					transform: scale(0.98);
					box-shadow: 0 10rpx 30rpx rgba(30, 136, 229, 0.12);
				}
				
				.search-placeholder {
					flex: 1;
					font-size: 28rpx;
					color: #9E9E9E;
					margin-left: 20rpx;
				}
			}
		}

		.features {
			margin: 50rpx 30rpx 0; // 进一步减少与搜索框的距离，从80rpx改为50rpx
			padding: 50rpx 20rpx;
			background-color: rgba(255, 255, 255, 0.98);
			border-radius: 40rpx;
			box-shadow: 0 20rpx 50rpx rgba(30, 136, 229, 0.1); // 更改阴影颜色为蓝色系
			display: flex;
			flex-wrap: wrap;
			justify-content: space-around; // 改为space-around，使四个按钮均匀分布
			position: relative;
			z-index: 5;

			// 中国风装饰图案增强
			&::before {
				content: '';
				position: absolute;
				top: 0;
				left: 0;
				right: 0;
				height: 70rpx;
				background: linear-gradient(to bottom,
						rgba(30, 136, 229, 0.08), // 使用主色调
						transparent);
				border-top-left-radius: 40rpx;
				border-top-right-radius: 40rpx;
				z-index: -1;
			}

			// 添加底部装饰
			&::after {
				content: '';
				position: absolute;
				bottom: 0;
				left: 20%;
				right: 20%;
				height: 2rpx;
				background: linear-gradient(to right,
						transparent,
						rgba(30, 136, 229, 0.2), // 使用主色调
						transparent);
			}

			.one {
				width: 25%; // 调整为25%，四个按钮平均分布
				display: flex;
				flex-direction: column;
				align-items: center;
				justify-content: center;
				transition: all 0.35s ease;
				position: relative;
				padding: 20rpx 0;

				&:active {
					transform: scale(0.92);
				}

				.icon-wrapper {
					width: 120rpx;
					height: 120rpx;
					background: linear-gradient(145deg, rgba(30, 136, 229, 0.08), rgba(30, 136, 229, 0.05));
					border-radius: 35rpx;
					display: flex;
					align-items: center;
					justify-content: center;
					margin-bottom: 20rpx;
					transition: all 0.35s ease;
					position: relative;
					overflow: hidden;
					box-shadow: 0 10rpx 20rpx rgba(30, 136, 229, 0.12);

					// 图标背景光效增强
					&::after {
						content: '';
						position: absolute;
						top: -50%;
						left: -50%;
						width: 200%;
						height: 200%;
						background: radial-gradient(circle at center,
								rgba(255, 255, 255, 0.4) 0%,
								transparent 70%);
						opacity: 0;
						transform: scale(1.5);
						transition: opacity 0.5s ease, transform 0.5s ease;
					}

					// 图标脉冲动画增强
					&::before {
						content: '';
						position: absolute;
						top: 0;
						left: 0;
						right: 0;
						bottom: 0;
						border-radius: 35rpx;
						background-color: rgba(255, 255, 255, 0.4);
						opacity: 0;
						transform: scale(0.8);
						animation: iconPulse 3s infinite;
					}

					// 为每个图标添加更丰富的样式
					&.icon-0 {
						background: linear-gradient(145deg, rgba(30, 136, 229, 0.12), rgba(30, 136, 229, 0.06));
						box-shadow: 0 10rpx 20rpx rgba(30, 136, 229, 0.12);

						&::before {
							background-color: rgba(30, 136, 229, 0.25);
							animation-delay: 0s;
						}
					}

					&.icon-1 {
						background: linear-gradient(145deg, rgba(0, 172, 193, 0.12), rgba(0, 172, 193, 0.06));
						box-shadow: 0 10rpx 20rpx rgba(0, 172, 193, 0.12);

						&::before {
							background-color: rgba(0, 172, 193, 0.25);
							animation-delay: 0.5s;
						}
					}

					&.icon-2 {
						background: linear-gradient(145deg, rgba(255, 160, 0, 0.12), rgba(255, 160, 0, 0.06));
						box-shadow: 0 10rpx 20rpx rgba(255, 160, 0, 0.12);

						&::before {
							background-color: rgba(255, 160, 0, 0.25);
							animation-delay: 1s;
						}
					}

					&.icon-3 {
						background: linear-gradient(145deg, rgba(30, 136, 229, 0.12), rgba(30, 136, 229, 0.06));
						box-shadow: 0 10rpx 20rpx rgba(30, 136, 229, 0.12);

						&::before {
							background-color: rgba(30, 136, 229, 0.25);
							animation-delay: 1.5s;
						}
					}

					&.icon-4 {
						background: linear-gradient(145deg, rgba(0, 172, 193, 0.12), rgba(0, 172, 193, 0.06));
						box-shadow: 0 10rpx 20rpx rgba(0, 172, 193, 0.12);

						&::before {
							background-color: rgba(0, 172, 193, 0.25);
							animation-delay: 2s;
						}
					}

					image {
						width: 64rpx;
						height: 64rpx;
						transition: all 0.35s ease;
						z-index: 1;
					}
				}

				.text {
					font-size: 28rpx;
					color: #333;
					text-align: center;
					font-weight: 500;
				}

				&:active .icon-wrapper {
					transform: translateY(-8rpx);
					box-shadow: 0 15rpx 25rpx rgba(30, 136, 229, 0.18);

					&::after {
						opacity: 1;
						transform: scale(1);
					}

					image {
						transform: scale(1.1);
					}
				}
			}
		}

		.hot-spots {
			margin: 60rpx 30rpx;
			padding: 20rpx 0;

			.title {
				display: flex;
				justify-content: space-between;
				align-items: center;
				margin-bottom: 30rpx;
				padding: 0 10rpx;

				.left {
					font-size: 42rpx;
					font-weight: 600;
					color: #333;
					display: flex;
					align-items: center;
					text-shadow: 0 4rpx 8rpx rgba(0, 0, 0, 0.1);

					.icon {
						margin-right: 12rpx;
						font-size: 46rpx;
					}
				}

				.right {
					display: flex;
					align-items: center;
					font-size: 28rpx;
					color: #fff;
					padding: 14rpx 24rpx;
					border-radius: 30rpx;
					background: linear-gradient(to right, rgba(30, 136, 229, 0.8), rgba(0, 172, 193, 0.8));
					transition: all 0.3s ease;
					box-shadow: 0 6rpx 16rpx rgba(30, 136, 229, 0.2);

					text {
						margin-right: 8rpx;
					}

					&:active {
						background: linear-gradient(to right, rgba(30, 136, 229, 0.9), rgba(0, 172, 193, 0.9));
						transform: scale(0.95);
						box-shadow: 0 4rpx 12rpx rgba(30, 136, 229, 0.15);
					}
				}
			}

			.category-tabs {
				margin: 0 10rpx 20rpx;
				position: relative;
				padding-left: 35rpx;
				
				.tabs-scroll {
					width: 100%;
					white-space: nowrap;
				}
				
				.tabs-container {
					display: inline-flex;
					padding: 10rpx 0;
					padding-left: 10rpx;
				}
				
				.tab-item {
					display: inline-flex;
					align-items: center;
					justify-content: center;
					height: 60rpx;
					padding: 0 25rpx;
					margin-right: 20rpx;
					background-color: #FFFFFF;
					border-radius: 30rpx;
					font-size: 26rpx;
					color: #666;
					box-shadow: 0 6rpx 16rpx rgba(30, 136, 229, 0.1);
					transition: all 0.3s ease;
					
					.tab-icon {
						margin-right: 6rpx;
						font-size: 22rpx;
					}
					
					&.active {
						background: linear-gradient(to right, rgba(30, 136, 229, 0.8), rgba(0, 172, 193, 0.8));
						color: #FFFFFF;
						box-shadow: 0 8rpx 20rpx rgba(30, 136, 229, 0.25);
						font-weight: 500;
						transform: scale(1.05);
					}
					
					&:active {
						transform: scale(0.95);
						box-shadow: 0 4rpx 10rpx rgba(30, 136, 229, 0.08);
					}
				}
			}

			.loading-container {
				display: flex;
				justify-content: center;
				align-items: center;
				margin: 60rpx 0;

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

			.list {
				.one {
					display: flex;
					background-color: #fff;
					border-radius: 24rpx;
					padding: 26rpx;
					margin-bottom: 35rpx;
					position: relative;
					box-shadow: 0 10rpx 30rpx rgba(30, 136, 229, 0.08);
					overflow: hidden;
					border: 1px solid rgba(30, 136, 229, 0.04);
					transition: all 0.3s ease;

					.left {
						position: relative;
						width: 240rpx;
						height: 180rpx;
						border-radius: 20rpx;
						overflow: hidden;
						background: linear-gradient(135deg, #f5f5f5, #e0e0e0);

						&::before {
							content: '';
							position: absolute;
							top: 0;
							left: 0;
							right: 0;
							bottom: 0;
							background: linear-gradient(180deg, rgba(0, 0, 0, 0) 60%, rgba(0, 0, 0, 0.3) 100%);
							z-index: 1;
						}

						image {
							width: 100%;
							height: 100%;
							transition: transform 0.5s ease;
						}

						.tag {
							position: absolute;
							top: 12rpx;
							left: 12rpx;
							background: linear-gradient(135deg, #1E88E5, #00ACC1);
							color: #fff;
							font-size: 22rpx;
							padding: 8rpx 16rpx;
							border-radius: 10rpx;
							font-weight: 500;
							box-shadow: 0 6rpx 12rpx rgba(30, 136, 229, 0.35);
							z-index: 2;
							
							&.hot-tag {
								background: linear-gradient(135deg, #F56565, #E53E3E);
								box-shadow: 0 6rpx 12rpx rgba(245, 101, 101, 0.35);
							}
						}
					}

					.right {
						flex: 1;
						padding-left: 26rpx;
						position: relative;
						height: 180rpx;
						display: flex;
						flex-direction: column;

						.title {
							font-size: 36rpx;
							font-weight: 600;
							color: #333;
							margin-bottom: 10rpx;
						}

						.desc {
							font-size: 26rpx;
							color: #666;
							margin-top: 6rpx;
							margin-bottom: 16rpx;
							line-height: 1.5;
							min-height: 78rpx;
							max-height: 78rpx;
							display: -webkit-box;
							-webkit-box-orient: vertical;
							-webkit-line-clamp: 2;
							line-clamp: 2;
							overflow: hidden;
							text-overflow: ellipsis;
						}

						.meta {
							display: flex;
							align-items: center;
							font-size: 24rpx;

							.rating {
								display: flex;
								align-items: center;
								margin-right: 24rpx;
								color: #ff9900;

								text {
									margin-left: 6rpx;
								}
							}

							.visits {
								display: flex;
								align-items: center;
								color: #666;

								text {
									margin-left: 6rpx;
								}
							}
						}
					}

					&:active {
						transform: scale(0.98) translateY(4rpx);
						box-shadow: 0 6rpx 16rpx rgba(0, 0, 0, 0.05);
						
						.left image {
							transform: scale(1.05);
						}
					}
				}

				.empty-tip {
					margin-top: 80rpx;
					display: flex;
					flex-direction: column;
					align-items: center;

					image {
						width: 300rpx;
						height: 300rpx;
						margin-bottom: 30rpx;
						opacity: 0.85;
					}

					text {
						font-size: 30rpx;
						color: #999;
					}
				}
			}
		}

		.bottom-decor {
			position: fixed;
			bottom: 0;
			left: 0;
			right: 0;
			height: 160rpx;
			background: linear-gradient(to top, rgba(249, 252, 255, 1), rgba(249, 252, 255, 0)); // 更改为新的背景色
			pointer-events: none;
		}

		// AI助手悬浮球样式
		.floating-ai-assistant {
			position: fixed;
			right: 45rpx;
			bottom: 20rpx; // 更接近tabbar，约在tabbar高度100rpx + 10rpx间距
			z-index: 1000;
			display: flex;
			flex-direction: column;
			align-items: center;
			
			.floating-button {
				position: relative;
				width: 70rpx; // 缩小尺寸，接近图片大小
				height: 70rpx;
				background: linear-gradient(135deg, rgba(0, 172, 193, 0.95), rgba(30, 136, 229, 0.95)); // 使用设计方案中的强调色
				border-radius: 50%;
				display: flex;
				align-items: center;
				justify-content: center;
				box-shadow: 0 8rpx 24rpx rgba(0, 172, 193, 0.35); // 调整阴影大小
				transition: all 0.3s ease;
				overflow: hidden;
				backdrop-filter: blur(10rpx);
				border: 2px solid rgba(255, 255, 255, 0.2);
				
				// 背景光效
				&::before {
					content: '';
					position: absolute;
					top: 0;
					left: 0;
					right: 0;
					bottom: 0;
					background: radial-gradient(circle at center, rgba(255, 255, 255, 0.3) 0%, transparent 70%);
					border-radius: 50%;
					opacity: 0;
					transform: scale(0.8);
					transition: all 0.3s ease;
				}
				
				.ai-avatar {
					width: 70rpx;
					height: 70rpx;
					border-radius: 50%;
					z-index: 2;
					transition: transform 0.3s ease;
				}
				
				&:active {
					transform: scale(0.9);
					box-shadow: 0 4rpx 16rpx rgba(0, 172, 193, 0.3);
					
					&::before {
						opacity: 1;
						transform: scale(1);
					}
					
					.ai-avatar {
						transform: scale(1.1);
					}
				}
			}
			
			.floating-hint {
				margin-top: 8rpx; // 减少间距
				font-size: 20rpx; // 略微缩小字体
				color: rgba(0, 172, 193, 0.8);
				background: rgba(255, 255, 255, 0.9);
				padding: 4rpx 8rpx; // 减少内边距
				border-radius: 10rpx;
				box-shadow: 0 2rpx 8rpx rgba(0, 0, 0, 0.1);
				font-weight: 500;
				opacity: 1; // 常显状态
				transform: scale(1); // 正常大小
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
					
					.ai-modal-title {
						font-size: 36rpx;
						font-weight: 600;
						text-shadow: 0 2rpx 4rpx rgba(0, 0, 0, 0.2);
					}
					
					.ai-modal-close {
						width: 60rpx;
						height: 60rpx;
						background-color: rgba(255, 255, 255, 0.2);
						border-radius: 50%;
						display: flex;
						align-items: center;
						justify-content: center;
						transition: all 0.3s ease;
						
						&:active {
							background-color: rgba(255, 255, 255, 0.3);
							transform: scale(0.9);
						}
					}
				}
				
				.ai-modal-body {
					flex: 1;
					position: relative;
					
					.ai-webview {
						width: 100%;
						height: 100%;
					}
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

	@keyframes rotateGradient {
		0% {
			transform: rotate(0deg);
		}

		100% {
			transform: rotate(360deg);
		}
	}

	@keyframes moveWave {
		0% {
			transform: translateX(0) translateY(0);
		}

		100% {
			transform: translateX(50%) translateY(-50%);
		}
	}

	@keyframes twinkle {
		0%, 100% {
			opacity: 0.4;
		}

		50% {
			opacity: 0.9;
		}
	}

	@keyframes fadeInUp {
		from {
			opacity: 0;
			transform: translateY(40rpx);
		}

		to {
			opacity: 1;
			transform: translateY(0);
		}
	}

	@keyframes floatCloud {
		0%, 100% {
			transform: translateY(0) translateX(0);
		}

		50% {
			transform: translateY(-20rpx) translateX(20rpx);
		}
	}

	// 功能区动画增强
	@keyframes iconPulse {
		0% {
			opacity: 0;
			transform: scale(0.8);
		}

		20% {
			opacity: 0.5;
		}

		50% {
			opacity: 0;
			transform: scale(1.2);
		}

		100% {
			opacity: 0;
			transform: scale(0.8);
		}
	}
</style>