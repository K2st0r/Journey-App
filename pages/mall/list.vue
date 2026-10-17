<template>
	<view class="list-container">
		<!-- 顶部标题栏 -->
		<view class="header" :style="{ paddingTop: statusBarHeight + 'px' }">
			<view class="back-btn" @tap="goBack">
				<uni-icons type="left" size="20" color="#fff"></uni-icons>
			</view>
			<text class="title">{{ pageTitle }}</text>
		</view>

		<!-- 商品列表 -->
		<scroll-view class="product-list" 
			:style="{ height: `calc(100vh - ${statusBarHeight + 88}px)`, top: statusBarHeight + 47 + 'px' }"
			scroll-y="true"
			@scrolltolower="loadMore"
			refresher-enabled
			@refresherrefresh="onRefresh"
			:refresher-triggered="isRefreshing">
			
			<!-- 网格布局 -->
			<view v-if="listType !== 'feature'" class="grid-list">
				<view class="product-item" v-for="(item, index) in products" :key="index" @tap="goToDetail(item.id)">
					<image :src="getImageUrl(item.image)" mode="aspectFill"></image>
					<view v-if="listType === 'new'" class="new-tag">新品</view>
					<view class="product-info">
						<view class="product-name">{{ item.name }}</view>
						<view class="product-price">¥{{ item.price }}</view>
					</view>
				</view>
			</view>

			<!-- 特色商品布局 -->
			<view v-else class="feature-list">
				<view class="feature-item" v-for="(item, index) in products" :key="index" @tap="goToDetail(item.id)">
					<image :src="getImageUrl(item.image)" mode="aspectFill"></image>
					<view class="feature-info">
						<view class="feature-name">{{ item.name }}</view>
						<view class="feature-desc">{{ item.description }}</view>
						<view class="feature-price">¥{{ item.price }}</view>
					</view>
				</view>
			</view>

			<!-- 加载状态 -->
			<view class="loading-more" v-if="isLoading">
				<uni-icons type="spinner-cycle" size="20" color="#2196F3"></uni-icons>
				<text>加载中...</text>
			</view>
			<view class="no-more" v-if="noMore">没有更多商品了</view>
			
			<!-- 无数据提示 -->
			<view class="empty-tip" v-if="!isLoading && products.length === 0">
				<image src="/static/empty.png" mode="aspectFit"></image>
				<text>暂无商品数据</text>
				<view class="ocean-decoration"></view>
			</view>
		</scroll-view>
	</view>
</template>

<script>
	// import { getProducts } from '@/static/mock/mall.js' // 注释掉静态数据引入
	import api from '@/api/index.js'

	export default {
		data() {
			return {
				statusBarHeight: 0,
				listType: 'hot', // hot, feature, new
				pageTitle: '热门推荐',
				isRefreshing: false,
				isLoading: false,
				noMore: false,
				page: 1,
				pageSize: 10,
				products: [],
				baseURL: 'https://api.zwolno.icu' // 添加baseURL以处理图片
			}
		},
		onLoad(options) {
			console.log('===== 商品列表页面初始化 =====');
			
			// 获取状态栏高度
			const systemInfo = uni.getSystemInfoSync()
			this.statusBarHeight = systemInfo.statusBarHeight
			console.log('设备信息:', systemInfo);

			// 设置列表类型和标题
			if (options.type) {
				this.listType = options.type
				console.log('列表类型:', this.listType);
				
				switch (options.type) {
					case 'hot':
						this.pageTitle = '热门推荐'
						break
					case 'feature':
						this.pageTitle = '特色商品'
						break
					case 'new':
						this.pageTitle = '新品上架'
						break
				}
			} else {
				console.warn('未指定列表类型，默认使用热门推荐');
			}

			// 加载商品数据
			this.loadProducts()
		},
		methods: {
			// 返回上一页
			goBack() {
				uni.navigateBack()
			},

			// 下拉刷新
			async onRefresh() {
				console.log('开始下拉刷新...');
				try {
					this.isRefreshing = true
					this.page = 1
					await this.loadProducts()
				} catch (error) {
					console.error('刷新失败:', error);
					uni.showToast({
						title: '刷新失败，请重试',
						icon: 'none'
					})
				} finally {
					this.isRefreshing = false
					console.log('下拉刷新完成');
				}
			},

			// 加载商品数据
			async loadProducts() {
				if (this.isLoading) return;
				console.log(`开始加载${this.listType}类型商品, 页码:${this.page}`);

				try {
					this.isLoading = true
					
					let apiMethod;
					// 根据不同类型选择不同的API方法
					switch (this.listType) {
						case 'hot':
							apiMethod = api.product.getHotProducts(this.pageSize, this.page);
							break;
						case 'feature':
							apiMethod = api.product.getFeatureProducts(this.pageSize, this.page);
							break;
						case 'new':
							apiMethod = api.product.getNewProducts(this.pageSize, this.page);
							break;
						default:
							apiMethod = api.product.getHotProducts(this.pageSize, this.page);
					}
					
					// 调用API获取数据
					await apiMethod
						.then(res => {
							console.log(`${this.listType}商品API响应:`, res);
							if (res.code === 200 && res.data) {
								const list = res.data.list || [];
								const total = res.data.total || 0;
								const hasMore = this.page * this.pageSize < total;
								
								// 如果是第一页，替换数据，否则追加数据
								if (this.page === 1) {
									this.products = list;
								} else {
									this.products = [...this.products, ...list];
								}
								
								// 更新是否还有更多数据的状态
								this.noMore = !hasMore;
								
								// 如果还有更多数据，页码加1
								if (hasMore) {
									this.page++;
								}
								
								console.log(`商品加载完成, 当前商品数:${this.products.length}, 总数:${total}, 是否有更多:${hasMore}`);
							} else {
								console.warn('商品响应异常:', res);
								uni.showToast({
									title: res.message || '获取数据失败',
									icon: 'none'
								});
							}
						})
						.catch(err => {
							console.error(`获取${this.listType}商品失败:`, err);
							console.log('错误详情:', err.response || err.message || err);
							uni.showToast({
								title: '加载失败，请重试',
								icon: 'none'
							});
							
							// 出错时使用模拟数据
							this.useMockData();
						});
				} finally {
					this.isLoading = false;
				}
			},
			
			// 使用模拟数据（API请求失败时的备选方案）
			useMockData() {
				console.log('使用模拟数据');
				import('@/static/mock/mall.js').then(module => {
					const response = module.getProducts(this.listType, this.page, this.pageSize);
					if (response.code === 200) {
						const { list, hasMore } = response.data;
						
						if (this.page === 1) {
							this.products = list;
						} else {
							this.products = [...this.products, ...list];
						}
						
						this.noMore = !hasMore;
						
						if (hasMore) {
							this.page++;
						}
						
						console.log('模拟数据加载完成:', this.products.length);
					}
				});
			},

			// 加载更多
			loadMore() {
				console.log('触发加载更多');
				if (!this.isLoading && !this.noMore) {
					this.loadProducts();
				}
			},

			// 跳转到商品详情
			goToDetail(id) {
				uni.navigateTo({
					url: `/pages/mall/detail?id=${id}`
				})
			},
			
			// 处理图片URL
			getImageUrl(image) {
				if (!image) {
					return '/static/default-product.png';
				}
				
				// 如果是完整URL，直接返回
				if (image.startsWith('http')) return image;
				
				// 如果是本地路径（以/static开头），直接返回
				if (image.startsWith('/static')) return image;
				
				// 否则拼接基础URL
				return `${this.baseURL}${image}`;
			}
		}
	}
</script>

<style lang="scss">
	.list-container {
		min-height: 100vh;
		background-color: #f8f8f8;

		.header {
			position: fixed;
			left: 0;
			right: 0;
			z-index: 100;
			height: 88rpx;
			background: linear-gradient(135deg, #2196F3, #1976D2);
			display: flex;
			align-items: center;
			padding: 0 30rpx;
			box-shadow: 0 4rpx 12rpx rgba(33, 150, 243, 0.2);

			.back-btn {
				width: 60rpx;
				height: 60rpx;
				display: flex;
				align-items: center;
				justify-content: center;
				background: rgba(255, 255, 255, 0.2);
				border-radius: 50%;
				margin-right: 10rpx;
				transition: all 0.3s ease;
				
				&:active {
					transform: scale(0.92);
					background: rgba(255, 255, 255, 0.3);
				}
			}

			.title {
				flex: 1;
				text-align: center;
				font-size: 32rpx;
				font-weight: bold;
				color: #fff;
				text-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
				letter-spacing: 1px;
			}
		}

		.product-list {
			position: fixed;
			left: 0;
			right: 0;
			bottom: 0;
			background-color: #f8f8f8;
			padding-top: 10rpx;

			.grid-list {
				display: flex;
				flex-wrap: wrap;
				padding: 20rpx;

				.product-item {
					position: relative;
					width: calc(50% - 20rpx);
					margin: 10rpx;
					background-color: #fff;
					border-radius: 12rpx;
					overflow: hidden;
					box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.08);
					transition: transform 0.3s ease, box-shadow 0.3s ease;
					
					&:active {
						transform: translateY(-2rpx);
						box-shadow: 0 8rpx 16rpx rgba(0, 0, 0, 0.12);
					}

					image {
						width: 100%;
						height: 240rpx;
						object-fit: cover;
					}

					.new-tag {
						position: absolute;
						top: 10rpx;
						right: 10rpx;
						background-color: #2196F3;
						color: #fff;
						font-size: 20rpx;
						padding: 6rpx 12rpx;
						border-radius: 6rpx;
						box-shadow: 0 2rpx 6rpx rgba(33, 150, 243, 0.3);
					}

					.product-info {
						padding: 16rpx;

						.product-name {
							font-size: 26rpx;
							color: #212121;
							margin-bottom: 8rpx;
							white-space: nowrap;
							overflow: hidden;
							text-overflow: ellipsis;
						}

						.product-price {
							font-size: 28rpx;
							color: #FF9800;
							font-weight: 600;
						}
					}
				}
			}

			.feature-list {
				padding: 20rpx;

				.feature-item {
					display: flex;
					background-color: #fff;
					border-radius: 12rpx;
					margin-bottom: 20rpx;
					overflow: hidden;
					box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.08);
					transition: transform 0.3s ease, box-shadow 0.3s ease;
					border-left: 3rpx solid #FF9800;
					
					&:active {
						transform: translateY(-2rpx);
						box-shadow: 0 8rpx 16rpx rgba(0, 0, 0, 0.12);
					}

					image {
						width: 240rpx;
						height: 180rpx;
						object-fit: cover;
					}

					.feature-info {
						flex: 1;
						padding: 20rpx;
						background-color: #FFF8E1;

						.feature-name {
							font-size: 28rpx;
							font-weight: 600;
							color: #212121;
							margin-bottom: 10rpx;
						}

						.feature-desc {
							font-size: 24rpx;
							color: #616161;
							margin-bottom: 20rpx;
							display: -webkit-box;
							-webkit-box-orient: vertical;
							-webkit-line-clamp: 2;
							overflow: hidden;
						}

						.feature-price {
							font-size: 30rpx;
							color: #FF9800;
							font-weight: 600;
						}
					}
				}
			}
		}

		.loading-more,
		.no-more {
			text-align: center;
			padding: 30rpx;
			color: #9E9E9E;
			font-size: 26rpx;
			display: flex;
			align-items: center;
			justify-content: center;

			.uni-icons {
				margin-right: 10rpx;
				animation: spin 1s linear infinite;
			}
		}

		// 添加空数据提示样式
		.empty-tip {
			display: flex;
			flex-direction: column;
			align-items: center;
			padding: 100rpx 0;
			position: relative;
			
			image {
				width: 200rpx;
				height: 200rpx;
				margin-bottom: 20rpx;
			}
			
			text {
				color: #9E9E9E;
				font-size: 28rpx;
			}
			
			.ocean-decoration {
				position: absolute;
				bottom: 0;
				left: 0;
				right: 0;
				height: 100rpx;
				background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%232196F3" fill-opacity="0.1" d="M0,160L48,186.7C96,213,192,267,288,261.3C384,256,480,192,576,186.7C672,181,768,235,864,234.7C960,235,1056,181,1152,170.7C1248,160,1344,192,1392,208L1440,224L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>');
				background-size: cover;
				opacity: 0.5;
			}
		}
		
		@keyframes spin {
			0% { transform: rotate(0deg); }
			100% { transform: rotate(360deg); }
		}
		
		@keyframes fadeInUp {
			from {
				opacity: 0;
				transform: translateY(20px);
			}
			to {
				opacity: 1;
				transform: translateY(0);
			}
		}
	}
</style> 