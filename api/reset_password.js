/**
 * 忘记密码API
 */
import request from './request.js'

const resetPassword = {
    /**
     * 验证用户名是否存在
     * @param {string} username - 用户名
     * @returns {Promise}
     */
    verifyUsername(username) {
        return request('/api/manage/reset_password', 'POST', {
            action: 'verify_username',
            username: username
        })
    },

    /**
     * 重置密码
     * @param {Object} data - 重置密码数据
     * @param {string} data.username - 用户名
     * @param {string} data.new_password - 新密码
     * @returns {Promise}
     */
    resetPassword(data) {
        return request('/api/manage/reset_password', 'POST', {
            action: 'reset_password',
            username: data.username,
            new_password: data.new_password
        })
    }
}

export default resetPassword