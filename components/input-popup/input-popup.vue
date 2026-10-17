<template>
	<view class="input-popup" v-if="show">
		<view class="popup-mask" @click="handleMaskClick"></view>
		<view class="popup-container">
			<view class="popup-header">
				<text class="popup-title">{{ title }}</text>
				<view class="popup-close" @tap="cancel">
					<text class="icon-close">×</text>
				</view>
			</view>
			
			<view class="popup-content">
				<view class="input-box">
					<input 
						class="popup-input"
						:type="type === 'password' ? 'password' : 'text'"
						:placeholder="placeholder"
						:value="inputValue"
						@input="onInput"
						@confirm="confirm"
						focus
					/>
				</view>
				
				<view class="error-tips" v-if="errorMsg">{{ errorMsg }}</view>
				
				<!-- 忘记密码链接 -->
				<view class="forgot-password-link" v-if="showForgotPassword" @tap="handleForgotPassword">
					<text class="link-text">忘记密码？</text>
				</view>
				
				<view class="popup-tips" v-if="showTips">
					<view v-if="type === 'password'" class="tips-item">
						<text class="icon-tips">!</text>
						<text class="tips-text">密码长度至少6位，不要使用简单密码</text>
					</view>
					<view v-if="type === 'phone'" class="tips-item">
						<text class="icon-tips">!</text>
						<text class="tips-text">请输入正确的11位手机号码</text>
					</view>
					<view v-if="type === 'nickname'" class="tips-item">
						<text class="icon-tips">!</text>
						<text class="tips-text">昵称长度应为2-20个字符，不能全为空格</text>
					</view>
				</view>
			</view>
			
			<view class="popup-footer">
				<view class="popup-btn cancel-btn" @tap="cancel">取消</view>
				<view 
					class="popup-btn confirm-btn" 
					:class="{'btn-disabled': !isValid || !inputValue}"
					@tap="confirm"
				>确定</view>
			</view>
		</view>
	</view>
</template>

<script>
	export default {
		name: 'InputPopup',
		props: {
			show: {
				type: Boolean,
				default: false
			},
			title: {
				type: String,
				default: '请输入'
			},
			placeholder: {
				type: String,
				default: '请输入内容'
			},
			type: {
				type: String,
				default: 'text' // text, password, phone, number
			},
			value: {
				type: String,
				default: ''
			},
			rules: {
				type: Object,
				default: () => ({})
			},
			closeOnMask: {
				type: Boolean,
				default: true
			},
			showForgotPassword: {
				type: Boolean,
				default: false
			}
		},
		data() {
			return {
				inputValue: '',
				errorMsg: '',
				isValid: true,
				showTips: false
			}
		},
		watch: {
			show(val) {
				if (val) {
					this.inputValue = this.value;
					this.showTips = true;
					this.errorMsg = '';
					this.validate();
				}
			},
			value(val) {
				if (this.show) {
					this.inputValue = val;
					this.validate();
				}
			}
		},
		methods: {
			onInput(e) {
				this.inputValue = e.detail.value;
				this.validate();
			},
			validate() {
				this.errorMsg = '';
				this.isValid = true;
				
				// 如果没有输入，先不显示错误
				if (!this.inputValue) {
					return;
				}
				
				// 根据不同类型进行验证
				switch(this.type) {
					case 'password':
						if (this.inputValue.length < 6) {
							this.errorMsg = '密码长度不能少于6位';
							this.isValid = false;
						}
						break;
						
					case 'phone':
						if (!/^1[3-9]\d{9}$/.test(this.inputValue)) {
							this.errorMsg = '请输入正确的手机号码';
							this.isValid = false;
						}
						break;
						
					default:
						break;
				}
				
				// 应用自定义规则
				if (this.rules.validate && typeof this.rules.validate === 'function') {
					const result = this.rules.validate(this.inputValue);
					if (result !== true) {
						this.errorMsg = typeof result === 'string' ? result : '输入不符合要求';
						this.isValid = false;
					}
				}
				
				// 如果有最小长度限制
				if (this.rules.minLength && this.inputValue.length < this.rules.minLength) {
					this.errorMsg = `长度不能少于${this.rules.minLength}位`;
					this.isValid = false;
				}
				
				// 如果有最大长度限制
				if (this.rules.maxLength && this.inputValue.length > this.rules.maxLength) {
					this.errorMsg = `长度不能超过${this.rules.maxLength}位`;
					this.isValid = false;
				}
			},
			confirm() {
				this.validate();
				if (this.isValid && this.inputValue) {
					this.$emit('confirm', this.inputValue);
				} else if (!this.inputValue) {
					this.errorMsg = '请输入内容';
				}
			},
			cancel() {
				this.$emit('cancel');
			},
			handleMaskClick() {
				if (this.closeOnMask) {
					this.cancel();
				}
			},
			handleForgotPassword() {
				this.$emit('forgot-password');
			}
		}
	}
</script>

<style lang="scss">
	.input-popup {
		position: fixed;
		top: 0;
		left: 0;
		right: 0;
		bottom: 0;
		z-index: 999;
		display: flex;
		align-items: center;
		justify-content: center;
		
		.popup-mask {
			position: absolute;
			top: 0;
			left: 0;
			right: 0;
			bottom: 0;
			background-color: rgba(0, 0, 0, 0.5);
			z-index: -1;
		}
		
		.popup-container {
			width: 80%;
			background-color: #FFFFFF;
			border-radius: 16rpx;
			overflow: hidden;
			box-shadow: 0 4rpx 24rpx rgba(0, 0, 0, 0.15);
			animation: popup-in 0.3s ease-out;
			
			.popup-header {
				display: flex;
				justify-content: space-between;
				align-items: center;
				padding: 30rpx;
				border-bottom: 2rpx solid #f5f5f5;
				
				.popup-title {
					font-size: 32rpx;
					font-weight: 500;
					color: #333;
				}
				
				.popup-close {
					width: 60rpx;
					height: 60rpx;
					display: flex;
					align-items: center;
					justify-content: center;
					
					.icon-close {
						font-size: 40rpx;
						color: #999;
						font-weight: 100;
					}
				}
			}
			
			.popup-content {
				padding: 30rpx;
				
				.input-box {
					border-bottom: 2rpx solid #e0e0e0;
					padding: 20rpx 0;
					margin-bottom: 10rpx;
					
					.popup-input {
						font-size: 30rpx;
						width: 100%;
						height: 80rpx;
						color: #333;
					}
				}
				
				.error-tips {
					color: #ff4d4f;
					font-size: 24rpx;
					padding: 10rpx 0;
					min-height: 30rpx;
				}

				.forgot-password-link {
					text-align: right;
					padding: 10rpx 0;
					
					.link-text {
						color: #1E88E5;
						font-size: 26rpx;
						text-decoration: underline;
						
						&:active {
							opacity: 0.7;
						}
					}
				}
				
				.popup-tips {
					margin-top: 20rpx;
					padding: 20rpx;
					background-color: #f8f8f8;
					border-radius: 8rpx;
					
					.tips-item {
						display: flex;
						align-items: flex-start;
						margin-bottom: 10rpx;
						
						.icon-tips {
							width: 28rpx;
							height: 28rpx;
							border-radius: 50%;
							background-color: #ff9900;
							color: #fff;
							display: flex;
							align-items: center;
							justify-content: center;
							font-size: 24rpx;
							margin-right: 10rpx;
							margin-top: 4rpx;
						}
						
						.tips-text {
							flex: 1;
							font-size: 24rpx;
							color: #666;
							line-height: 36rpx;
						}
					}
				}
			}
			
			.popup-footer {
				display: flex;
				border-top: 2rpx solid #f5f5f5;
				
				.popup-btn {
					flex: 1;
					height: 100rpx;
					line-height: 100rpx;
					text-align: center;
					font-size: 32rpx;
					
					&:active {
						background-color: #f9f9f9;
					}
				}
				
				.cancel-btn {
					color: #666;
					border-right: 2rpx solid #f5f5f5;
				}
				
				.confirm-btn {
					color: #ff6b6b;
					font-weight: 500;
				}
				
				.btn-disabled {
					color: #ccc;
				}
			}
		}
	}
	
	@keyframes popup-in {
		from {
			transform: translateY(30rpx);
			opacity: 0;
		}
		to {
			transform: translateY(0);
			opacity: 1;
		}
	}
</style> 