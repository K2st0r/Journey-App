/**
 * API配置文件
 * 包含API基础URL和其他API相关配置
 */

// API基础URL
export const baseUrl = 'https://api.zwolno.icu';

// API版本
export const apiVersion = 'v1';

// 请求超时时间(毫秒)
export const timeout = 30000;

// 是否开启调试模式
export const debug = false;

// API路径前缀
export const apiPrefix = '/api';

// 状态码定义
export const statusCode = {
  SUCCESS: 200,
  UNAUTHORIZED: 401,
  FORBIDDEN: 403,
  NOT_FOUND: 404,
  SERVER_ERROR: 500
};

// 错误消息
export const errorMessages = {
  NETWORK_ERROR: '网络请求失败，请检查网络连接',
  TIMEOUT_ERROR: '请求超时，请稍后重试',
  SERVER_ERROR: '服务器错误，请稍后重试',
  UNKNOWN_ERROR: '未知错误，请稍后重试'
}; 