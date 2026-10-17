<template>
	<view class="splash-container">
		<image class="splash-image" src="/static/open/image.gif" mode="aspectFit"></image>
		<view class="skip-button" @tap="skipToHome">跳过</view>
	</view>
</template>

<script>
	export default {
		data() {
			return {
				timer: null
			}
		},
		onLoad() {
			// 设置计时器，3秒后自动跳转到主页
			this.timer = setTimeout(() => {
				uni.switchTab({
					url: '/pages/index/index'
				});
			}, 3000);
		},
		onUnload() {
			// 页面卸载时清除计时器
			if(this.timer) {
				clearTimeout(this.timer);
			}
		},
		methods: {
			// 点击跳过
			skipToHome() {
				if(this.timer) {
					clearTimeout(this.timer);
				}
				uni.switchTab({
					url: '/pages/index/index'
				});
			}
		}
	}
</script>

<style lang="scss">
	.splash-container {
		width: 100%;
		height: 100vh;
		background-color: #FFFFFF;
		display: flex;
		justify-content: center;
		align-items: center;
		position: relative;
		
		.splash-image {
			width: 70%;
			height: 70%;
			object-fit: contain;
			animation: fadeIn 0.8s ease-in-out;
		}
		
		@keyframes fadeIn {
			from {
				opacity: 0;
				transform: scale(0.9);
			}
			to {
				opacity: 1;
				transform: scale(1);
			}
		}
		
		.skip-button {
			position: absolute;
			bottom: 80rpx;
			right: 40rpx;
			padding: 10rpx 30rpx;
			background-color: rgba(0, 0, 0, 0.1);
			border-radius: 30rpx;
			font-size: 24rpx;
			color: #333;
			z-index: 10;
		}
	}
</style> 