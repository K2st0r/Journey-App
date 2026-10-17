<template>
	<view class="category-container">
		<!-- 顶部导航栏 -->
		<view class="header" :style="{ paddingTop: statusBarHeight + 'px' }">
			<view class="back-btn" @tap="goBack">
				<uni-icons type="left" size="20" color="#fff"></uni-icons>
			</view>
			<text class="title">{{ categoryName }}</text>
		</view>

		<!-- 商品列表 -->
		<scroll-view class="product-list" scroll-y="true" 
			:style="{ height: `calc(100vh - ${statusBarHeight + 88}px)`, paddingTop: statusBarHeight + 47 + 'px' }"
			@scrolltolower="loadMore"
			refresher-enabled
			@refresherrefresh="onRefresh"
			:refresher-triggered="isRefreshing">
			
			<!-- 空状态 -->
			<view class="empty-tip" v-if="!isLoading && products.length === 0">
				<image src="/static/empty.png" mode="aspectFit"></image>
				<text>暂无分类商品</text>
				<view class="ocean-decoration"></view>
			</view>
			
			<view class="grid-list" v-else>
				<view class="product-item" v-for="(item, index) in products" :key="index" @tap="goToDetail(item.id)">
					<image :src="getImageUrl(item.image)" mode="aspectFill"></image>
					<view v-if="isNew(item.id)" class="new-tag">新品</view>
					<view class="product-info">
						<view class="product-name">{{ item.name }}</view>
						<view class="product-desc">{{ item.description }}</view>
						<view class="product-price">
							<text class="price">¥{{ item.price }}</text>
							<text class="sales">已售 {{ item.sales || 0 }}</text>
						</view>
					</view>
				</view>
			</view>

			<!-- 加载状态 -->
			<view class="loading-more" v-if="isLoading">
				<uni-icons type="spinner-cycle" size="20" color="#2196F3"></uni-icons>
				<text>加载中...</text>
			</view>
			<view class="no-more" v-if="noMore">没有更多商品了</view>
		</scroll-view>
	</view>
</template>

<script>
	import api from '@/api/index.js'
	// import { categories, getCategoryProducts } from '@/static/mock/mall.js' // 注释掉静态数据引入

	export default {
		data() {
			return {
				statusBarHeight: 0,
				categoryId: null,
				categoryName: '',
				products: [],
				page: 1,
				pageSize: 10,
				isLoading: false,
				noMore: false,
				isRefreshing: false,
				baseURL: 'https://api.zwolno.icu' // 添加baseURL以处理图片
			}
		},
		onLoad(options) {
			console.log('===== 分类页面初始化 =====');
			
			// 获取状态栏高度
			const systemInfo = uni.getSystemInfoSync()
			this.statusBarHeight = systemInfo.statusBarHeight
			console.log('设备信息:', systemInfo);

			// 获取分类ID和名称
			if (options.id) {
				this.categoryId = Number(options.id)
				console.log('分类ID:', this.categoryId);
				
				// 从API获取分类信息
				this.loadCategoryInfo();
				this.loadProducts();
			} else {
				console.error('缺少分类ID参数');
				uni.showToast({
					title: '参数错误',
					icon: 'none'
				});
			}
		},
		methods: {
			// 返回上一页
			goBack() {
				uni.navigateBack()
			},

			// 判断是否为新品
			isNew(id) {
				return id >= 300 && id < 400
			},

			// 下拉刷新
			async onRefresh() {
				console.log('开始下拉刷新...');
				this.isRefreshing = true
				this.page = 1
				await this.loadProducts()
				this.isRefreshing = false
				console.log('下拉刷新完成');
			},
			
			// 加载分类信息
			loadCategoryInfo() {
				console.log('加载分类信息...');
				api.product.getCategoryDetail(this.categoryId)
					.then(res => {
						console.log('分类详情API响应:', res);
						if (res.code === 200 && res.data) {
							this.categoryName = res.data.name;
							console.log('分类名称:', this.categoryName);
						} else {
							console.warn('分类详情响应异常:', res);
							this.categoryName = '商品分类';
						}
					})
					.catch(err => {
						console.error('获取分类详情失败:', err);
						this.categoryName = '商品分类';
					});
			},

			// 加载商品数据
			async loadProducts() {
				if (this.isLoading) return;
				console.log(`开始加载分类${this.categoryId}商品, 页码:${this.page}`);

				try {
					this.isLoading = true;
					
					// 添加调试日志
					console.log(`调用API: getCategoryProducts(${this.categoryId}, ${this.page}, ${this.pageSize})`);
					
					// 从API加载分类商品 - 修正方法名称
					await api.product.getCategoryProducts(this.categoryId, this.page, this.pageSize)
						.then(res => {
							console.log('分类商品API响应:', res);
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
								console.warn('分类商品响应异常:', res);
								uni.showToast({
									title: res.message || '获取数据失败',
									icon: 'none'
								});
							}
						})
						.catch(err => {
							console.error('获取分类商品失败:', err);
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
					const response = module.getCategoryProducts(this.categoryId, this.page, this.pageSize);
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
	.category-container {
		min-height: 100vh;
		background-color: #f8f8f8;
		position: relative;

		.header {
			position: fixed;
			left: 0;
			right: 0;
			top: 0;
			z-index: 100;
			height: 88rpx;
			background: linear-gradient(135deg, #2196F3, #1976D2);
			display: flex;
			align-items: center;
			padding: 0 30rpx;
			box-shadow: 0 4rpx 12rpx rgba(33, 150, 243, 0.2);
			position: relative;

			.back-btn {
				width: 60rpx;
				height: 60rpx;
				display: flex;
				align-items: center;
				justify-content: center;
				background: rgba(255, 255, 255, 0.2);
				border-radius: 50%;
				transition: all 0.3s ease;
				position: absolute;
				left: 30rpx;
				z-index: 2;
				
				&:active {
					transform: scale(0.92);
					background: rgba(255, 255, 255, 0.3);
				}
			}

			.title {
				position: absolute;
				left: 0;
				right: 0;
				text-align: center;
				font-size: 32rpx;
				font-weight: bold;
				color: #fff;
				text-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
				letter-spacing: 1px;
				z-index: 1;
			}
		}

		.product-list {
			position: absolute;
			left: 0;
			right: 0;
			top: 0;
			background-color: #f8f8f8;
			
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

			.grid-list {
				display: flex;
				flex-wrap: wrap;
				padding: 20rpx;
				animation: fadeIn 0.5s ease-out;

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

						.product-desc {
							font-size: 24rpx;
							color: #616161;
							margin-bottom: 8rpx;
							display: -webkit-box;
							-webkit-box-orient: vertical;
							-webkit-line-clamp: 2;
							overflow: hidden;
							height: 68rpx;
						}

						.product-price {
							display: flex;
							align-items: center;
							justify-content: space-between;

							.price {
								font-size: 28rpx;
								color: #FF9800;
								font-weight: 600;
							}

							.sales {
								font-size: 22rpx;
								color: #9E9E9E;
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
		}
		
		@keyframes spin {
			0% { transform: rotate(0deg); }
			100% { transform: rotate(360deg); }
		}
		
		@keyframes fadeIn {
			from {
				opacity: 0;
				transform: translateY(10px);
			}
			to {
				opacity: 1;
				transform: translateY(0);
			}
		}
	}
</style> 