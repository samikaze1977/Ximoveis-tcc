import styles from './TermsPage.module.css'

/** Texto curto, repetido no rodapé: o aviso de direitos dos anúncios de demonstração. */
export const DEMO_RIGHTS_NOTICE =
  'Imagens e dados dos anúncios de demonstração: direitos totalmente reservados aos respectivos titulares (QuintoAndar e anunciantes). Uso exclusivamente acadêmico, para demonstração.'

/**
 * Termos de uso e aviso legal do HomeLink. O sistema é um projeto acadêmico
 * (TCC): parte dos anúncios exibidos é de demonstração e usa imagens e dados de
 * mercado de terceiros, com os direitos reservados a eles.
 */
export default function TermsPage() {
  return (
    <section className={styles.page}>
      <div className={`container ${styles.content}`}>
        <h1 className={styles.title}>Termos de uso e aviso legal</h1>
        <p className={styles.updated}>Atualizado em 23/11/2026</p>

        <h2 className={styles.heading}>1. Sobre o HomeLink</h2>
        <p>
          O HomeLink é um projeto acadêmico, desenvolvido como Trabalho de Conclusão de Curso (TCC) na Etec,
          Centro Paula Souza. Ele reúne anúncios de imóveis e de serviços residenciais, mostra os dados de
          contato do anunciante e <strong>não intermedeia negociações</strong>: não há pagamento, contrato nem
          chat dentro da plataforma. Anunciar não tem custo.
        </p>

        <h2 className={styles.heading}>2. Anúncios de demonstração</h2>
        <p>
          Para apresentar o funcionamento do sistema, parte dos anúncios é de <strong>demonstração</strong>. Eles
          são identificados na descrição e <strong>não representam imóveis disponíveis</strong> para compra ou
          aluguel. Os usuários e os contatos desses anúncios são fictícios.
        </p>

        <h2 className={styles.heading}>3. Direitos sobre imagens e dados</h2>
        <p>
          As imagens e os dados de mercado (como preço, área, endereço e características) dos anúncios de
          demonstração foram obtidos de anúncios públicos do QuintoAndar e pertencem, <strong>com todos os
          direitos reservados</strong>, ao QuintoAndar, aos anunciantes e aos titulares das fotografias.
        </p>
        <p>
          Esse material é usado <strong>exclusivamente para fins acadêmicos e de demonstração</strong> do
          sistema. É proibido copiar, redistribuir, vender ou usar essas imagens e dados para qualquer fim
          comercial. O HomeLink não tem qualquer vínculo, parceria ou patrocínio com o QuintoAndar.
        </p>
        <p>
          Se você é titular de algum conteúdo e deseja que ele seja removido, entre em contato com a equipe do
          projeto, e a remoção será feita.
        </p>

        <h2 className={styles.heading}>4. Conteúdo enviado pelos usuários</h2>
        <p>
          Quem anuncia declara ter o direito de usar as fotos e os textos que envia e é o único responsável por
          eles. A equipe pode pausar ou remover anúncios denunciados ou que violem estes termos. Os dados de
          contato só aparecem para usuários cadastrados.
        </p>

        <h2 className={styles.heading}>5. Dados pessoais</h2>
        <p>
          Os dados cadastrados (nome, e-mail, telefone e CPF) servem apenas para o funcionamento da plataforma
          e para o contato entre as partes. Você pode editar ou excluir sua conta a qualquer momento no seu
          perfil.
        </p>

        <h2 className={styles.heading}>6. Mapas e localização</h2>
        <p>
          Os mapas usam o Google Maps, e a localização dos endereços é obtida com serviços de geocodificação.
          Nos anúncios de demonstração, a localização é aproximada.
        </p>
      </div>
    </section>
  )
}
