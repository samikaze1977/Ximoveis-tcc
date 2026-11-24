import { useState } from 'react'
import {
  ArrowLeftIcon,
  ClockIcon,
  HeartIcon,
  MapPinIcon,
  ShieldIcon,
  TrashIcon,
  WrenchIcon,
} from '../icons/Icons'
import { useAuth } from '../../context/AuthContext'
import { useFavorites } from '../../context/FavoritesContext'
import ImageGallery from './ImageGallery'
import PropertySpecs from './PropertySpecs'
import Tour3D from '../Tour3D/Tour3D'
import StreetViewImovel from '../StreetView/StreetViewImovel'
import OwnerContactCard from './OwnerContactCard'
import ReportDialog from './ReportDialog'
import DeleteConfirmDialog from './DeleteConfirmDialog'
import { formatAddress, propertyExtras } from '../../utils/listingFormat'
import styles from './PropertyDetails.module.css'

const TYPE_LABELS = {
  venda: 'Venda',
  aluguel: 'Aluguel',
  temporada: 'Temporada',
}

/** Rótulos das comodidades; a API devolve os valores do enum, em inglês. */
const AMENITY_LABELS = {
  Parking: 'Garagem',
  Pool: 'Piscina',
  Gym: 'Academia',
  Elevator: 'Elevador',
  Ordinance: 'Portaria 24h',
  Furnished: 'Mobiliado',
  'Air Conditioning': 'Ar-condicionado',
  Terrace: 'Varanda',
  Grill: 'Churrasqueira',
  'Leisure Area': 'Área de lazer',
  'Pet Friendly': 'Aceita pets',
  Accessibility: 'Acessibilidade',
  Backyard: 'Quintal',
  Laundry: 'Área de serviço',
  'Built-in Wardrobes': 'Armários embutidos',
  Playground: 'Playground',
  'Party Room': 'Salão de festas',
  'Security 24h': 'Segurança 24h',
  'Heated Pool': 'Piscina aquecida',
  Sauna: 'Sauna',
  'Hot Tub': 'Hidromassagem',
  'Gourmet Area': 'Espaço gourmet',
  'Sports Court': 'Quadra poliesportiva',
  'Tennis Court': 'Quadra de tênis',
  Playroom: 'Brinquedoteca',
  Coworking: 'Coworking',
  'Bike Rack': 'Bicicletário',
  Garden: 'Jardim',
  Fireplace: 'Lareira',
  Closet: 'Closet',
  'Home Office': 'Escritório',
  'Planned Kitchen': 'Cozinha planejada',
  'Solar Energy': 'Energia solar',
  'Gas Heating': 'Aquecimento a gás',
  Generator: 'Gerador',
  'Security Cameras': 'Câmeras de segurança',
  'Electric Fence': 'Cerca elétrica',
  'Electronic Gate': 'Portão eletrônico',
}

function AmenityList({ amenities }) {
  return (
    <div className={styles.sectionCard}>
      <h2 className={styles.sectionTitle}>Comodidades</h2>
      <ul className={styles.amenityList}>
        {amenities.map((amenity) => (
          <li className={styles.amenityItem} key={amenity}>
            <span className={styles.amenityDot} aria-hidden="true" />
            {AMENITY_LABELS[amenity] ?? amenity}
          </li>
        ))}
      </ul>
    </div>
  )
}

function ServiceFacts({ category, priceUnit }) {
  return (
    <div className={styles.sectionCard}>
      <h2 className={styles.sectionTitle}>Sobre o serviço</h2>
      <div className={styles.serviceFacts}>
        <div className={styles.specItem}>
          <span className={styles.specIconWrap}>
            <WrenchIcon className={styles.specIcon} />
          </span>
          <div>
            <p className={styles.specLabel}>Categoria</p>
            <p className={styles.specValue}>{category}</p>
          </div>
        </div>

        {priceUnit && (
          <div className={styles.specItem}>
            <span className={styles.specIconWrap}>
              <ClockIcon className={styles.specIcon} />
            </span>
            <div>
              <p className={styles.specLabel}>Cobrança</p>
              <p className={styles.specValue}>{priceUnit}</p>
            </div>
          </div>
        )}
      </div>
    </div>
  )
}

export default function PropertyDetails({ property, onBack, onDelete, onAuthRequired, sidebarExtra }) {
  const { isAuthenticated, isAdmin } = useAuth()
  const { isFavorite, toggleFavorite } = useFavorites()
  const [isReportOpen, setIsReportOpen] = useState(false)
  const [isDeleteConfirmOpen, setIsDeleteConfirmOpen] = useState(false)

  const {
    kind,
    type,
    price,
    title,
    description,
    owner,
    bedrooms,
    bathrooms,
    area,
    images,
    image,
    location,
    category,
    priceUnit,
    amenities,
  } = property
  const address = property.address

  // Serviço divide a mesma página do imóvel, mas não tem quartos, banheiros nem
  // metragem: no lugar da ficha do imóvel entra a do serviço.
  const isService = kind === 'service'

  const favorite = isFavorite(property.id, property.isFavorited)

  function handleFavoriteClick() {
    if (!isAuthenticated) {
      onAuthRequired?.()
      return
    }

    toggleFavorite(property.id)
  }

  function handleReportClick() {
    if (!isAuthenticated) {
      onAuthRequired?.()
      return
    }

    setIsReportOpen(true)
  }

  return (
    <>
      <section className={styles.header}>
        <div className="container">
          <div className={styles.headerTop}>
            <button type="button" className={styles.backButton} onClick={onBack}>
              <ArrowLeftIcon className={styles.backIcon} />
              Voltar
            </button>

            <div className={styles.headerActions}>
              {!isAdmin && (
                <button
                  type="button"
                  className={`${styles.actionButton} ${favorite ? styles.actionButtonActive : ''}`}
                  aria-pressed={favorite}
                  onClick={handleFavoriteClick}
                >
                  <HeartIcon className={styles.actionIcon} fill={favorite ? 'currentColor' : 'none'} />
                  {favorite ? 'Favoritado' : 'Favoritar'}
                </button>
              )}

              <button
                type="button"
                className={`${styles.actionButton} ${styles.actionButtonReport}`}
                onClick={handleReportClick}
              >
                <ShieldIcon className={styles.actionIcon} />
                Denunciar Anúncio
              </button>

              {onDelete && (
                <button
                  type="button"
                  className={`${styles.actionButton} ${styles.actionButtonDelete}`}
                  onClick={() => setIsDeleteConfirmOpen(true)}
                >
                  <TrashIcon className={styles.actionIcon} />
                  Excluir Anúncio
                </button>
              )}
            </div>
          </div>

          <div className={styles.badgeRow}>
            <span
              className={`${styles.typeBadge} ${type === 'aluguel' ? styles.typeBadgeAluguel : styles.typeBadgeVenda}`}
            >
              {isService ? 'Serviço' : TYPE_LABELS[type]}
            </span>
          </div>

          <h1 className={styles.title}>{title}</h1>
          <div className={styles.addressRow}>
            <span className={styles.address}>
              <MapPinIcon className={styles.addressIcon} />
              {address ? formatAddress(address) : location}
            </span>
            {!isService && !address && !isAuthenticated && (
              <button type="button" className={styles.addressHint} onClick={() => onAuthRequired?.()}>
                Entre para ver o endereço completo
              </button>
            )}
          </div>
        </div>
      </section>

      <section className={styles.content}>
        <div className="container">
          <div className={styles.grid}>
            <div className={styles.mainColumn}>
              <ImageGallery images={images && images.length > 0 ? images : [image]} alt={title} />

              {description && (
                <div className={styles.sectionCard}>
                  <h2 className={styles.sectionTitle}>Descrição</h2>
                  <p className={styles.description}>{description}</p>
                </div>
              )}

              {isService ? (
                <ServiceFacts category={category} priceUnit={priceUnit} />
              ) : (
                <>
                  <PropertySpecs bedrooms={bedrooms} bathrooms={bathrooms} area={area} extras={propertyExtras(property)} />
                  {amenities?.length > 0 && <AmenityList amenities={amenities} />}
                  <Tour3D url={property.model3dUrl} size={property.model3dSize} />
                  {/* key: ao trocar de anúncio sem desmontar a página, o panorama do imóvel anterior seria reaproveitado */}
                  <StreetViewImovel key={`${property.latitude},${property.longitude}`} latitude={property.latitude} longitude={property.longitude} locationPrecision={property.locationPrecision} />
                </>
              )}
            </div>

            <div className={styles.sidebar}>
              <OwnerContactCard price={price} owner={owner} contacts={property.contacts} onAuthRequired={onAuthRequired} />
              {sidebarExtra}
            </div>
          </div>
        </div>
      </section>

      {isReportOpen && <ReportDialog property={property} onClose={() => setIsReportOpen(false)} />}

      {isDeleteConfirmOpen && (
        <DeleteConfirmDialog
          onCancel={() => setIsDeleteConfirmOpen(false)}
          onConfirm={() => {
            setIsDeleteConfirmOpen(false)
            onDelete?.()
          }}
        />
      )}
    </>
  )
}
