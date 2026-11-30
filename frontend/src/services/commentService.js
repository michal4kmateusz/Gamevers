import api from './api'

const commentService = {

  // POBIERANIE KOMENTARZY

  async getComments(gameId, page = 1) {
    const response = await api.get(
      `/games/${gameId}/comments`,
      {
        params: {
          page
        }
      }
    )

    return response.data
  },

  // DODAWANIE KOMENTARZA

  async createComment(gameId, content) {
    const response = await api.post(
      `/games/${gameId}/comments`,
      {
        content
      }
    )

    return response.data
  },

  // EDYTOWANIE KOMENTARZA

  async updateComment(commentId, content) {
    const response = await api.patch(
      `/comments/${commentId}`,
      {
        content
      }
    )

    return response.data
  },

  // USUWANIE KOMENTARZA

  async deleteComment(commentId) {
    const response = await api.delete(
      `/comments/${commentId}`
    )

    return response.data
  },

  // POBIERANIE ODPOWIEDZI

  async getReplies(commentId, page = 1) {
    const response = await api.get(
      `/comments/${commentId}/replies`,
      {
        params: {
          page
        }
      }
    )

    return response.data
  },

  // DODAWANIE ODPOWIEDZI

  async createReply(commentId, content) {
    const response = await api.post(
      `/comments/${commentId}/replies`,
      {
        content
      }
    )

    return response.data
  }
  ,
  async likeComment(id) {
    return (await api.post(`/comments/${id}/like`)).data
  },
  async unlikeComment(id) {
    return (await api.delete(`/comments/${id}/like`)).data
  }
}

export default commentService
